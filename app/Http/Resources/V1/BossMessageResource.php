<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BossMessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sender' => $this->sender,
            'content' => $this->content,
            'turn_number' => (int) $this->turn_number,
            'score_delta' => (int) $this->score_delta,
            'feedback' => $this->feedback_json,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
