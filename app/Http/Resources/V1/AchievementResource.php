<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AchievementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'title' => $this->title,
            'description' => $this->description,
            'icon' => $this->icon,
            'accent_hex' => $this->accent_hex,
            'xp_reward' => (int) $this->xp_reward,
            'unlocked' => (bool) ($this->unlocked ?? false),
            'unlocked_at' => $this->unlocked_at ?? null,
            'claimed' => (bool) ($this->claimed ?? false),
            'claimed_at' => $this->claimed_at ?? null,
        ];
    }
}
