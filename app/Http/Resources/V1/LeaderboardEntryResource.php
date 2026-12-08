<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaderboardEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'rank_position' => $this->rank_position,
            'name' => $this->user?->name ?? 'Learner',
            'avatar_url' => $this->user?->profile?->avatar_url ?? $this->user?->avatar_url,
            'tier' => $this->tier ? new TierResource($this->tier) : null,
            'season_xp' => (int) $this->season_xp,
            'wins' => (int) $this->wins,
            'losses' => (int) $this->losses,
            'draws' => (int) $this->draws,
            'is_me' => $request->user()?->id === $this->user_id,
        ];
    }
}
