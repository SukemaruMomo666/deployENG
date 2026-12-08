<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AiGenerationLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'provider' => $this->provider,
            'model' => $this->model,
            'feature' => $this->feature,
            'prompt_hash' => $this->prompt_hash,
            'status' => $this->status,
            'latency_ms' => (int) $this->latency_ms,
            'tokens_used' => $this->tokens_used,
            'response_summary' => $this->response_summary_json,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
