<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProviderProfile;
use Illuminate\Http\Request;

/**
 * Licence verification. A verified licence lets a provider charge higher prices.
 */
class ProviderController extends Controller
{
    public function index(Request $request)
    {
        $query = ProviderProfile::with('user')->withCount('skills')->latest();

        match ($request->input('filter')) {
            'pending'  => $query->whereNotNull('license_path')->where('license_verified', false),
            'verified' => $query->where('license_verified', true),
            // "No licence" = nothing uploaded AND not verified (the same rows that show "None" in the Licence column).
            'none'     => $query->where(fn ($q) => $q->whereNull('license_path')->orWhere('license_path', ''))->where('license_verified', false),
            default    => null,
        };

        return view('admin.providers', [
            'profiles' => $query->paginate(15)->withQueryString(),
        ]);
    }

    public function verify(ProviderProfile $profile)
    {
        abort_unless($profile->hasLicense(), 422, 'This provider has not uploaded a licence.');

        $profile->update(['license_verified' => true]);

        return back()->with('status', "{$profile->user->name}'s licence is verified.");
    }

    public function revoke(ProviderProfile $profile)
    {
        $profile->update(['license_verified' => false]);
        $profile->enforcePriceCap();

        return back()->with('status', "Verification removed for {$profile->user->name}. Prices were capped to the unlicensed limit.");
    }
}
