<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserStatisticResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $accuracy = $this->questions_answered > 0
            ? (int) round(($this->questions_correct / $this->questions_answered) * 100)
            : 0;

        return [
            'total_xp' => $this->total_xp,
            'current_level' => $this->current_level,
            'lessons_completed' => $this->lessons_completed,
            'questions_answered' => $this->questions_answered,
            'questions_correct' => $this->questions_correct,
            'accuracy_percent' => $accuracy,
            'matches_played' => $this->matches_played,
            'matches_won' => $this->matches_won,
            'matches_lost' => $this->matches_lost,
            'matches_drawn' => $this->matches_drawn,
            'boss_wins' => $this->boss_wins,
            'total_study_minutes' => $this->total_study_minutes,
            'last_studied_at' => $this->last_studied_at?->toIso8601String(),
        ];
    }
}
