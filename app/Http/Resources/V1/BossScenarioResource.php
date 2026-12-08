<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BossScenarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'setting_label' => $this->setting_label,
            'boss_name' => $this->boss_name,
            'boss_role' => $this->boss_role,
            'difficulty' => $this->difficulty ?? 'medium',
            'personality' => $this->personality,
            'conversation_style' => $this->conversation_style,
            'character_visual' => $this->character_visual_json ?? [],
            'description' => $this->description,
            'opening_line' => $this->opening_line,
            'objectives' => $this->objectives_json ?? [],
            'accent_hex' => $this->accent_hex,
            'soft_hex' => $this->soft_hex,
            'time_limit_seconds' => (int) ($this->time_limit_seconds ?? 240),
            'max_turns' => (int) ($this->max_turns ?? 3),
            'badge_code' => $this->badge_code,
            'badge_title' => $this->badge_title,
            'is_active' => (bool) $this->is_active,
        ];
    }
}
