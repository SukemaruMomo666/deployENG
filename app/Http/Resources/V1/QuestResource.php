<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'quest_id' => $this->quest_id,
            'code' => $this->quest?->code,
            'title' => $this->quest?->title,
            'description' => $this->quest?->description,
            'type' => $this->quest?->type,
            'period' => $this->quest?->period ?? (($this->quest?->is_daily ?? true) ? 'daily' : 'weekly'),
            'is_daily' => (bool) ($this->quest?->is_daily ?? true),
            'progress' => (int) $this->progress,
            'target_count' => (int) ($this->quest?->target_count ?? 1),
            'xp_reward' => (int) ($this->quest?->xp_reward ?? 0),
            'gems_reward' => (int) ($this->quest?->gems_reward ?? 0),
            'completed' => (bool) $this->completed,
            'claimed' => $this->claimed_at !== null,
            'quest_date' => $this->quest_date,
            'period_key' => $this->period_key,
        ];
    }
}
