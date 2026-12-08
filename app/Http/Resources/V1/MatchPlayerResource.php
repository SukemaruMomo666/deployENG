<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MatchPlayerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'slot' => (int) $this->slot,
            'is_ai' => (bool) $this->is_ai,
            'display_name' => $this->display_name,
            'avatar_url' => $this->user?->profile?->avatar_url ?? $this->user?->avatar_url,
            'hp' => (int) $this->hp,
            'score' => (int) $this->score,
            'correct_count' => (int) $this->correct_count,
            'wrong_count' => (int) $this->wrong_count,
            'result' => $this->result,
            'xp_earned' => (int) $this->xp_earned,
            'connection_status' => $this->connection_status ?? 'connected',
            'disconnected_at' => $this->disconnected_at?->toIso8601String(),
            'tier' => $this->user?->tier ? new TierResource($this->user->tier) : null,
        ];
    }
}
