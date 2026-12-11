<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class ProviderProfile extends Model
{
    protected $fillable = [
        'user_id', 'headline', 'bio', 'state', 'city', 'years_experience',
        'photo_path', 'license_path', 'license_number', 'license_verified',
        'work_days', 'work_from', 'work_to', 'is_published',
        'response_avg_minutes', 'response_samples',
    ];

    protected function casts(): array
    {
        return [
            'work_days'        => 'array',
            'license_verified' => 'boolean',
            'is_published'     => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'provider_skills')
            ->withPivot('price', 'level')
            ->withTimestamps();
    }

    /** Reviews are stored against the provider's user id. */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'provider_id', 'user_id');
    }

    public function completedJobs(): HasMany
    {
        return $this->hasMany(Conversation::class, 'provider_id', 'user_id')
            ->where('conversations.status', 'completed');
    }

    /**
     * Base query used by the provider list, compare page, profile page and home page.
     * Adds: display_price (lowest price, or price of the chosen skill),
     * reviews_avg_rating, reviews_avg_efficiency_rating, reviews_count, completed_jobs_count.
     */
    public static function listing(?int $skillId = null): Builder
    {
        $price = DB::table('provider_skills')
            ->selectRaw('MIN(provider_skills.price)')
            ->whereColumn('provider_skills.provider_profile_id', 'provider_profiles.id');

        if ($skillId) {
            $price->where('provider_skills.skill_id', $skillId);
        }

        return static::query()
            ->select('provider_profiles.*')
            ->addSelect(['display_price' => $price])
            ->withAvg('reviews', 'rating')
            ->withAvg('reviews', 'efficiency_rating')
            ->withCount(['reviews', 'completedJobs'])
            ->with(['user', 'skills']);
    }

    public function hasLicense(): bool
    {
        return ! empty($this->license_path);
    }

    /** A verified licence unlocks a higher maximum price. */
    public function maxRate(): int
    {
        return $this->license_verified
            ? (int) config('servora.max_rate_licensed')
            : (int) config('servora.max_rate_unlicensed');
    }

    /** Pull any skill price that is above the provider's current limit back down to it. */
    public function enforcePriceCap(): void
    {
        DB::table('provider_skills')
            ->where('provider_profile_id', $this->id)
            ->where('price', '>', $this->maxRate())
            ->update(['price' => $this->maxRate()]);
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? asset('storage/' . $this->photo_path) : null;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->user->name ?? ''));
        $out = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $out .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $out !== '' ? $out : '?';
    }

    public function responseLabel(): string
    {
        if ($this->response_avg_minutes === null) {
            return 'New';
        }

        $minutes = (int) $this->response_avg_minutes;
        if ($minutes < 1) {
            return '< 1 min';
        }
        if ($minutes < 60) {
            return "~{$minutes} min";
        }

        return '~' . round($minutes / 60, 1) . ' hr';
    }

    public function workTimeLabel(): string
    {
        $days = collect($this->work_days ?? [])
            ->map(fn ($d) => config('servora.days.' . $d, $d))
            ->implode(', ');

        return ($days ?: 'Days not set') . ' · ' . substr($this->work_from, 0, 5) . '–' . substr($this->work_to, 0, 5);
    }
}
