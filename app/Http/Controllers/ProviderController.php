<?php

namespace App\Http\Controllers;

use App\Models\ProviderProfile;
use App\Models\Review;
use App\Models\Skill;
use Illuminate\Http\Request;

/**
 * Public provider directory: search, filter, compare and profile pages.
 */
class ProviderController extends Controller
{
    public function index(Request $request)
    {
        $skillId = $request->integer('skill') ?: null;

        $query = ProviderProfile::listing($skillId)
            ->where('provider_profiles.is_published', true)
            ->whereHas('user', fn ($u) => $u->where('is_active', true))
            // Only providers who offer the chosen skill.
            ->whereHas('skills', function ($s) use ($skillId) {
                if ($skillId) {
                    $s->where('skills.id', $skillId);
                }
            });

        if ($term = trim((string) $request->input('q'))) {
            $like = '%' . $term . '%';
            $query->where(function ($w) use ($like) {
                $w->where('provider_profiles.headline', 'like', $like)
                    ->orWhere('provider_profiles.bio', 'like', $like)
                    ->orWhere('provider_profiles.city', 'like', $like)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like))
                    ->orWhereHas('skills', fn ($s) => $s->where('skills.name', 'like', $like));
            });
        }

        if ($state = $request->input('state')) {
            $query->where('provider_profiles.state', $state);
        }

        if ($request->boolean('licensed')) {
            $query->where('provider_profiles.license_verified', true);
        }

        if ($day = $request->input('day')) {
            if (array_key_exists($day, config('servora.days'))) {
                $query->whereJsonContains('provider_profiles.work_days', $day);
            }
        }

        match ($request->input('sort', 'best')) {
            'price_low'  => $query->orderBy('display_price')->orderByDesc('reviews_avg_rating'),
            'price_high' => $query->orderByDesc('display_price'),
            'response'   => $query->orderByRaw('response_avg_minutes is null')->orderBy('response_avg_minutes'),
            'efficiency' => $query->orderByDesc('reviews_avg_efficiency_rating'),
            'reviews'    => $query->orderByDesc('reviews_count'),
            default      => $query->orderByDesc('reviews_avg_rating')->orderByDesc('completed_jobs_count'),
        };

        return view('providers.index', [
            'providers' => $query->paginate(12)->withQueryString(),
            'skills'    => Skill::orderBy('name')->get(),
            'skillId'   => $skillId,
        ]);
    }

    public function compare(Request $request)
    {
        $ids = collect($request->input('ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->take(4)
            ->values();

        $skillId = $request->integer('skill') ?: null;

        $profiles = ProviderProfile::listing($skillId)
            ->whereIn('provider_profiles.id', $ids)
            ->where('provider_profiles.is_published', true)
            ->get()
            ->sortBy(fn ($p) => $ids->search($p->id))
            ->values();

        return view('providers.compare', [
            'profiles'   => $profiles,
            'skills'     => Skill::orderBy('name')->get(),
            'skillId'    => $skillId,
            'bestPrice'  => $profiles->min('display_price'),
            'bestRating' => $profiles->max('reviews_avg_rating'),
            'bestEff'    => $profiles->max('reviews_avg_efficiency_rating'),
            'bestResp'   => $profiles->whereNotNull('response_avg_minutes')->min('response_avg_minutes'),
        ]);
    }

    public function show(Request $request, int $id)
    {
        $profile = ProviderProfile::listing()
            ->where('provider_profiles.id', $id)
            ->firstOrFail();

        $viewer = $request->user();
        $canSee = $profile->is_published && $profile->user->is_active;
        if (! $canSee && ! ($viewer && ($viewer->isAdmin() || $viewer->id === $profile->user_id))) {
            abort(404);
        }

        // Reviews are anonymous: only ratings, comment and date are ever read here.
        $reviews = Review::where('provider_id', $profile->user_id)
            ->select(['id', 'rating', 'efficiency_rating', 'comment', 'created_at'])
            ->latest()
            ->paginate(8);

        // Summary written by the "What is really wrong?" AI, kept for two hours.
        $issueBrief = session('issue_brief');
        if (! is_array($issueBrief) || ($issueBrief['at'] ?? 0) < now()->subHours(2)->timestamp) {
            $issueBrief = null;
        }

        return view('providers.show', [
            'profile'    => $profile,
            'skills'     => $profile->skills->sortBy('pivot.price'),
            'reviews'    => $reviews,
            'issueBrief' => $issueBrief,
        ]);
    }
}
