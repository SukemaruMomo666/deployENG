<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'display_name' => $this->display_name,
            'bio' => $this->bio,
            'avatar_url' => $this->avatar_url,
            'country_code' => $this->country_code,
            'english_level' => $this->english_level,
            'cefr_level' => $this->cefr_level ?? 'A2',
            'learning_goals' => $this->learning_goals_json ?? [],
            'weak_topics' => $this->weak_topics_json ?? [],
            'vocabulary_mastered_count' => (int) ($this->vocabulary_mastered_count ?? 0),
            'grammar_mastery_pct' => (int) ($this->grammar_mastery_pct ?? 0),
            'native_language' => $this->native_language ?? 'Bahasa Indonesia',
            'daily_goal_minutes' => $this->daily_goal_minutes,
        ];
    }
}
