<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LearningSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'learning_lesson_id' => $this->learning_lesson_id,
            'mode' => $this->mode,
            'difficulty' => $this->difficulty,
            'total_questions' => (int) $this->total_questions,
            'correct_count' => (int) $this->correct_count,
            'score' => (int) $this->score,
            'xp_earned' => (int) $this->xp_earned,
            'status' => $this->status,
            'started_at' => $this->started_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
        ];
    }
}
