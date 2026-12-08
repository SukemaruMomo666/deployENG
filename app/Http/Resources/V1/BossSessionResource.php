<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BossSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $remainingSeconds = 0;
        if ($this->status === 'active' && $this->expires_at) {
            $remainingSeconds = max(0, (int) now()->diffInSeconds($this->expires_at, false));
        }

        return [
            'id' => $this->id,
            'status' => $this->status,
            'turn_count' => (int) $this->turn_count,
            'max_turns' => (int) $this->max_turns,
            'total_score' => (int) $this->total_score,
            'xp_earned' => (int) $this->xp_earned,
            'time_limit_seconds' => (int) ($this->time_limit_seconds ?? 240),
            'remaining_seconds' => $remainingSeconds,
            'timed_out' => (bool) $this->timed_out,
            'rubric_scores' => $this->rubric_scores_json ?? [],
            'objectives_progress' => $this->objectives_progress_json ?? [],
            'evaluation_summary' => $this->evaluation_summary_json,
            'badge_awarded' => $this->badge_awarded_json,
            'transcript' => $this->transcript_json ?? [],
            'started_at' => $this->started_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'scenario' => new BossScenarioResource($this->whenLoaded('scenario')),
            'messages' => BossMessageResource::collection($this->whenLoaded('messages')),
        ];
    }
}
