<?php

namespace App\Http\Resources\V1;

use App\Models\MatchAnswer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GameMatchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $userId = $request->user()?->id;
        $currentRound = (int) $this->current_round;
        $currentQuestion = null;
        $myAnsweredCurrent = false;
        $completedRounds = [];

        if ($this->relationLoaded('questions')) {
            $activeMq = $this->questions->firstWhere('round_number', $currentRound);
            if ($activeMq && $activeMq->relationLoaded('question') && $activeMq->question) {
                $currentQuestion = new QuestionResource($activeMq->question);
            }
            if ($activeMq && $userId) {
                $myAnsweredCurrent = MatchAnswer::where('match_question_id', $activeMq->id)
                    ->where('user_id', $userId)
                    ->exists();
            }

            foreach ($this->questions as $mq) {
                $isFinishedRound = $mq->ended_at !== null || in_array($this->status, ['completed', 'abandoned'], true);
                if ($isFinishedRound && $mq->relationLoaded('question') && $mq->question) {
                    $q = $mq->question;
                    $expectedIdx = $q->correct_answer_json['index'] ?? 0;
                    $correctDisplay = $q->correct_answer_json['value']
                        ?? ($q->options_json[$expectedIdx] ?? '');

                    $completedRounds[] = [
                        'round_number' => (int) $mq->round_number,
                        'prompt' => $q->prompt,
                        'correct_answer' => (string) $correctDisplay,
                        'explanation' => $q->explanation,
                    ];
                }
            }
        }

        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'invite_code' => $this->invite_code,
            'mode' => $this->mode,
            'status' => $this->status,
            'is_ai_opponent' => (bool) $this->is_ai_opponent,
            'max_hp' => (int) $this->max_hp,
            'total_rounds' => (int) $this->total_rounds,
            'current_round' => $currentRound,
            'round_seconds' => (int) $this->round_seconds,
            'grace_period_seconds' => (int) ($this->grace_period_seconds ?? 30),
            'winner_user_id' => $this->winner_user_id,
            'abandoned_by_user_id' => $this->abandoned_by_user_id,
            'friendly_bet_note' => $this->friendly_bet_note,
            'rules' => $this->rules_snapshot_json,
            'started_at' => $this->started_at?->toIso8601String(),
            'countdown_ends_at' => $this->countdown_ends_at?->toIso8601String(),
            'round_started_at' => $this->round_started_at?->toIso8601String(),
            'ended_at' => $this->ended_at?->toIso8601String(),
            'players' => MatchPlayerResource::collection($this->whenLoaded('players')),
            'current_question' => $currentQuestion,
            'my_answered_current_round' => $myAnsweredCurrent,
            'completed_rounds' => $completedRounds,
            'rounds' => $this->whenLoaded('questions', function () {
                return $this->questions->map(fn ($mq) => [
                    'id' => $mq->id,
                    'round_number' => (int) $mq->round_number,
                    'question_id' => $mq->question_id,
                    'question' => $mq->relationLoaded('question') && $mq->question
                        ? new QuestionResource($mq->question)
                        : null,
                ])->values();
            }),
        ];
    }
}
