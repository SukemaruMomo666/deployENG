<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LearningAttemptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'question_id' => $this->question_id,
            'learning_session_id' => $this->learning_session_id,
            'learning_lesson_id' => $this->learning_lesson_id,
            'submitted_answer' => $this->submitted_answer_json['value'] ?? $this->submitted_answer_json,
            'is_correct' => (bool) $this->is_correct,
            'timed_out' => (bool) $this->timed_out,
            'points_awarded' => (int) $this->points_awarded,
            'response_time_ms' => (int) $this->response_time_ms,
            'evaluation_meta' => $this->evaluation_meta_json,
            'attempted_at' => $this->attempted_at?->toIso8601String(),
            'question' => new QuestionResource($this->whenLoaded('question')),
        ];
    }
}
