<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\ProviderProfile;
use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function dashboard(Request $request)
    {
        $profile = $this->profile($request);
        $profile = ProviderProfile::listing()->where('provider_profiles.id', $profile->id)->firstOrFail();

        $conversations = Conversation::with(['customer', 'skill', 'latestMessage'])
            ->where('provider_id', $request->user()->id);

        $counts = [
            'open'      => (clone $conversations)->whereIn('status', ['negotiating', 'deal'])->count(),
            'deals'     => (clone $conversations)->where('status', 'deal')->count(),
            'completed' => (clone $conversations)->where('status', 'completed')->count(),
        ];

        $recent = (clone $conversations)->orderByDesc('updated_at')->limit(5)->get();

        // Simple profile completeness checklist.
        $checks = [
            'Headline'            => (bool) $profile->headline,
            'About you'           => (bool) $profile->bio,
            'Profile photo'       => (bool) $profile->photo_path,
            'At least one skill'  => $profile->skills->isNotEmpty(),
            'Working days set'    => ! empty($profile->work_days),
            'Licence uploaded'    => $profile->hasLicense(),
        ];
        $completeness = (int) round(collect($checks)->filter()->count() / count($checks) * 100);

        return view('provider.dashboard', compact('profile', 'counts', 'recent', 'checks', 'completeness'));
    }

    public function edit(Request $request)
    {
        $profile = $this->profile($request)->load(['user', 'skills']);

        return view('provider.profile', [
            'profile'   => $profile,
            'allSkills' => Skill::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $profile = $this->profile($request);
        $user    = $request->user();

        $data = $request->validate([
            'headline'         => ['nullable', 'string', 'max:120'],
            'bio'              => ['nullable', 'string', 'max:2000'],
            'state'            => ['required', Rule::in(config('servora.states'))],
            'city'             => ['nullable', 'string', 'max:80'],
            'years_experience' => ['required', 'integer', 'min:0', 'max:60'],
            'phone'            => ['required', 'string', 'max:30'],
            'work_days'        => ['nullable', 'array'],
            'work_days.*'      => [Rule::in(array_keys(config('servora.days')))],
            'work_from'        => ['required', 'date_format:H:i'],
            'work_to'          => ['required', 'date_format:H:i', 'after:work_from'],
            'photo'            => ['nullable', 'image', 'max:2048'],
            'license'          => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'license_number'   => ['nullable', 'string', 'max:60'],
        ]);

        $fields = [
            'headline'         => $data['headline'] ?? null,
            'bio'              => $data['bio'] ?? null,
            'state'            => $data['state'],
            'city'             => $data['city'] ?? null,
            'years_experience' => $data['years_experience'],
            'work_days'        => array_values($data['work_days'] ?? []),
            'work_from'        => $data['work_from'],
            'work_to'          => $data['work_to'],
            'license_number'   => $data['license_number'] ?? null,
            'is_published'     => $request->boolean('is_published'),
        ];

        if ($request->hasFile('photo')) {
            if ($profile->photo_path) {
                Storage::disk('public')->delete($profile->photo_path);
            }
            $fields['photo_path'] = $request->file('photo')->store('photos', 'public');
        }

        // Licences are private files; a new upload must be re-verified by an admin.
        if ($request->hasFile('license')) {
            if ($profile->license_path) {
                Storage::disk('local')->delete($profile->license_path);
            }
            $fields['license_path']     = $request->file('license')->store('licenses', 'local');
            $fields['license_verified'] = false;
        } elseif ($request->boolean('remove_license') && $profile->license_path) {
            Storage::disk('local')->delete($profile->license_path);
            $fields['license_path']     = null;
            $fields['license_number']   = null;
            $fields['license_verified'] = false;
        }

        $profile->update($fields);
        $user->update(['phone' => $data['phone'], 'state' => $data['state']]);

        // Losing a verified licence also lowers the price ceiling.
        $profile->enforcePriceCap();

        return redirect()->route('provider.profile.edit')->with('status', 'Profile saved.');
    }

    /** Money held, released and refunded for this provider's jobs (demo payments). */
    public function earnings(Request $request)
    {
        $payments = Conversation::with(['customer', 'skill'])
            ->where('provider_id', $request->user()->id)
            ->where('payment_status', '!=', Conversation::PAY_UNPAID)
            ->latest('updated_at')
            ->get();

        $released = $payments->where('payment_status', Conversation::PAY_RELEASED);
        $held     = $payments->where('payment_status', Conversation::PAY_HELD);
        $refunded = $payments->where('payment_status', Conversation::PAY_REFUNDED);

        $totals = [
            'released'   => $released->sum(fn ($c) => $c->providerPayout()),
            'held'       => $held->sum(fn ($c) => $c->providerPayout()),
            'commission' => $released->sum(fn ($c) => $c->effectiveCommission()),
            'refunded'   => (int) $refunded->sum('agreed_price'),
        ];

        // Agreed deals where the customer has not paid yet: do not start these jobs.
        $awaiting = Conversation::where('provider_id', $request->user()->id)
            ->where('status', Conversation::DEAL)
            ->where('payment_status', Conversation::PAY_UNPAID)
            ->count();

        return view('provider.earnings', compact('payments', 'totals', 'awaiting'));
    }

    public function storeSkill(Request $request)
    {
        $profile = $this->profile($request);

        $data = $request->validate([
            'skill_id'  => ['nullable', 'integer', 'exists:skills,id'],
            'new_skill' => ['nullable', 'string', 'max:60'],
            'price'     => ['required', 'integer', 'min:1'],
            'level'     => ['required', Rule::in(['expert', 'experienced', 'learning'])],
        ]);

        if (empty($data['skill_id']) && trim((string) ($data['new_skill'] ?? '')) === '') {
            return back()->withErrors(['skill_id' => 'Choose a skill from the list or type a new one.'])->withInput();
        }

        $max = $profile->maxRate();
        if ($data['price'] > $max) {
            $hint = $profile->license_verified
                ? ''
                : ' Upload a licence and get it verified to raise the limit to RM ' . config('servora.max_rate_licensed') . '.';

            return back()->withErrors(['price' => "Your maximum price per skill is RM {$max}." . $hint])->withInput();
        }

        $skill = ! empty($data['skill_id'])
            ? Skill::findOrFail($data['skill_id'])
            : Skill::firstOrCreate(['name' => Str::title(trim($data['new_skill']))]);

        $profile->skills()->syncWithoutDetaching([
            $skill->id => ['price' => $data['price'], 'level' => $data['level']],
        ]);

        return redirect(route('provider.profile.edit') . '#skills')->with('status', "{$skill->name} saved.");
    }

    public function destroySkill(Request $request, Skill $skill)
    {
        $this->profile($request)->skills()->detach($skill->id);

        return redirect(route('provider.profile.edit') . '#skills')->with('status', 'Skill removed.');
    }

    /** Licence files are private: only the owner and admins can open them. */
    public function license(Request $request, ProviderProfile $profile)
    {
        $user = $request->user();

        abort_unless($user->isAdmin() || $user->id === $profile->user_id, 403);
        abort_unless($profile->license_path && Storage::disk('local')->exists($profile->license_path), 404);

        return response()->file(Storage::disk('local')->path($profile->license_path));
    }

    private function profile(Request $request): ProviderProfile
    {
        // Safety net: provider accounts created by hand still get a profile.
        return ProviderProfile::firstOrCreate(
            ['user_id' => $request->user()->id],
            [
                'state'     => $request->user()->state,
                'work_days' => ['mon', 'tue', 'wed', 'thu', 'fri'],
            ]
        );
    }
}
