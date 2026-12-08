<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $today = app(\App\Services\StreakService::class)->localNow($this->resource)->toDateString();
        $streakActiveToday = (int) $this->daily_streak > 0
            && $this->last_activity_date !== null
            && $this->last_activity_date->toDateString() === $today;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'avatar_url' => $this->profile?->avatar_url ?? $this->avatar_url,
            'role' => $this->role,
            'is_banned' => (bool) $this->is_banned,
            'xp' => (int) $this->xp,
            'level' => (int) $this->level,
            'daily_streak' => (int) $this->daily_streak,
            'longest_streak' => (int) $this->longest_streak,
            'last_activity_date' => $this->last_activity_date?->toDateString(),
            'streak_active_today' => $streakActiveToday,
            'gems' => (int) $this->gems,
            'preferred_difficulty' => $this->preference?->preferred_difficulty ?? $this->preferred_difficulty,
            'tier' => $this->whenLoaded('tier', fn () => $this->tier ? new TierResource($this->tier) : null),
            'profile' => $this->whenLoaded('profile', fn () => $this->profile ? new UserProfileResource($this->profile) : null),
            'statistics' => $this->whenLoaded('statistic', fn () => $this->statistic ? new UserStatisticResource($this->statistic) : null),
            'preferences' => $this->whenLoaded('preference', fn () => $this->preference ? [
                'preferred_difficulty' => $this->preference->preferred_difficulty,
                'sound_enabled' => $this->preference->sound_enabled,
                'daily_reminders' => $this->preference->daily_reminders,
                'match_alerts' => $this->preference->match_alerts,
                'reduced_motion' => $this->preference->reduced_motion,
                'locale' => $this->preference->ui_language ?: ($this->preference->locale ?: 'id'),
                'ui_language' => $this->preference->ui_language ?: 'id',
                'english_variety' => $this->preference->english_variety ?: 'both',
                'show_translations_default' => (bool) ($this->preference->show_translations_default ?? true),
                'immersion_mode' => (bool) ($this->preference->immersion_mode ?? false),
                'timezone' => $this->preference->timezone,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
