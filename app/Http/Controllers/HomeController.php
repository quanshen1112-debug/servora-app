<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\ProviderProfile;
use App\Models\Skill;

class HomeController extends Controller
{
    public function index()
    {
        $topProviders = ProviderProfile::listing()
            ->where('provider_profiles.is_published', true)
            ->whereHas('skills')
            ->whereHas('user', fn ($u) => $u->where('is_active', true))
            ->orderByDesc('reviews_avg_rating')
            ->orderByDesc('completed_jobs_count')
            ->limit(3)
            ->get();

        $skills = Skill::withCount('providers')->orderBy('name')->get();

        $stats = [
            'providers' => ProviderProfile::where('is_published', true)->count(),
            'jobs'      => Conversation::where('status', 'completed')->count(),
            'states'    => ProviderProfile::whereNotNull('state')->distinct()->count('state'),
        ];

        return view('home', compact('topProviders', 'skills', 'stats'));
    }
}
