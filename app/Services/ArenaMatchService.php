<?php

namespace App\Services;

use App\Events\ArenaMatchCompleted;
use App\Events\ArenaMatchUpdated;
use App\Models\ArenaMatch;
use App\Models\ArenaMatchRound;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ArenaMatchService
{
    public function __construct(
        private GameRuleService $rules,
        private AnswerEvaluationService $evaluator,
        private ProgressionService $progression,
    ) {}

    public function createOrMatchmake(User $user, string $mode = 'auto', ?string $friendlyBetNote = null): ArenaMatch
    {
        $maxHp = $this->rules->getInt('arena_max_hp', 100);
        $totalRounds = $this->rules->getInt('arena_total_rounds', 5);
        $roundSeconds = $this->rules->getInt('arena_round_seconds', 22);
        $wrongDmg = $this->rules->getInt('arena_wrong_damage', 25);
        $timeoutDmg = $this->rules->getInt('arena_timeout_damage', 20);

        if ($mode === 'auto') {
            $openMatch = ArenaMatch::where('status', 'waiting')
                ->where('is_ai_opponent', false)
                ->where('player1_id', '!=', $user->id)
                ->whereNull('player2_id')
                ->latest('id')
                ->first();

            if ($openMatch) {
                return $this->joinMatch($openMatch, $user);
            }
        }

        $questions = Question::whereIn('mode', ['multiple_choice', 'vocabulary', 'timed'])
            ->where('is_approved', true)
            ->inRandomOrder()
            ->limit($totalRounds)
            ->pluck('id')
            ->all();

        $isAi = $mode === 'ai';

        return DB::transaction(function () use (
            $user,
            $isAi,
            $friendlyBetNote,
            $maxHp,
            $totalRounds,
            $roundSeconds,
            $wrongDmg,
            $timeoutDmg,
            $questions
        ) {
            $match = ArenaMatch::create([
                'invite_code' => strtoupper(Str::random(6)),
                'player1_id' => $user->id,
                'player2_id' => null,
                'is_ai_opponent' => $isAi,
                'ai_opponent_name' => $isAi ? 'Pippin Owl Rival' : null,
                'status' => $isAi ? 'active' : 'waiting',
                'current_round' => 1,
                'total_rounds' => count($questions),
                'player1_hp' => $maxHp,
                'player2_hp' => $maxHp,
                'player1_score' => 0,
                'player2_score' => 0,
                'friendly_bet_note' => $friendlyBetNote ? trim($friendlyBetNote) : null,
                'rules_snapshot_json' => [
                    'max_hp' => $maxHp,
                    'wrong_damage' => $wrongDmg,
                    'timeout_damage' => $timeoutDmg,
                    'round_seconds' => $roundSeconds,
                    'total_rounds' => count($questions),
                ],
                'question_ids_json' => $questions,
                'started_at' => $isAi ? now() : null,
                'round_started_at' => $isAi ? now() : null,
                'last_heartbeat_p1' => now(),
            ]);

            foreach ($questions as $idx => $qid) {
                ArenaMatchRound::create([
                    'arena_match_id' => $match->id,
                    'round_number' => $idx + 1,
                    'question_id' => $qid,
                    'p1_hp_after' => $maxHp,
                    'p2_hp_after' => $maxHp,
                ]);
            }

            return $match->fresh(['player1.tier', 'player2.tier', 'rounds.question.category']);
        });
    }

    public function joinByCode(User $user, string $code): ArenaMatch
    {
        $match = ArenaMatch::where('invite_code', strtoupper(trim($code)))
            ->where('status', 'waiting')
            ->firstOrFail();

        return $this->joinMatch($match, $user);
    }

    public function joinMatch(ArenaMatch $match, User $user): ArenaMatch
    {
        if ($match->player1_id === $user->id) {
            return $match->fresh(['player1.tier', 'player2.tier', 'rounds.question.category']);
        }
        if ($match->status !== 'waiting' || $match->player2_id !== null) {
            abort(422, 'This match is no longer open to join.');
        }

        $match->update([
            'player2_id' => $user->id,
            'status' => 'active',
            'started_at' => now(),
            'round_started_at' => now(),
            'last_heartbeat_p2' => now(),
        ]);

        broadcast(new ArenaMatchUpdated($match->fresh()))->toOthers();

        return $match->fresh(['player1.tier', 'player2.tier', 'rounds.question.category']);
    }

    public function submitRoundAnswer(
        ArenaMatch $match,
        User $user,
        int $roundNumber,
        mixed $submittedAnswer,
        bool $timedOut = false,
        int $timeMs = 0
    ): array {
        if ($match->status !== 'active') {
            abort(422, 'This match is not currently active.');
        }

        if ($roundNumber !== (int) $match->current_round) {
            abort(422, 'Submitted round does not match active round.');
        }

        $isP1 = $match->player1_id === $user->id;
        $isP2 = $match->player2_id === $user->id;
        if (! $isP1 && ! $isP2) {
            abort(403, 'You are not a participant in this match.');
        }

        return DB::transaction(function () use (
            $match,
            $isP1,
            $roundNumber,
            $submittedAnswer,
            $timedOut,
            $timeMs
        ) {
            $match = ArenaMatch::where('id', $match->id)->lockForUpdate()->firstOrFail();
            $round = ArenaMatchRound::where('arena_match_id', $match->id)
                ->where('round_number', $roundNumber)
                ->lockForUpdate()
                ->firstOrFail();

            $question = $round->question;
            $rules = $match->rules_snapshot_json;
            $wrongDmg = (int) ($rules['wrong_damage'] ?? 25);
            $timeoutDmg = (int) ($rules['timeout_damage'] ?? 20);

            $eval = $timedOut
                ? [
                    'is_correct' => false,
                    'points_awarded' => 0,
                    'correct_answer_display' => '',
                    'explanation' => $question->explanation,
                ]
                : $this->evaluator->evaluate($question, $submittedAnswer, $timeMs);

            if ($isP1 && $round->p1_correct === null) {
                $round->p1_answer_json = $timedOut ? ['timeout' => true] : ['answer' => $submittedAnswer];
                $round->p1_correct = $eval['is_correct'];
                $round->p1_time_ms = $timeMs;
                $match->last_heartbeat_p1 = now();

                if ($eval['is_correct']) {
                    $match->player1_score += $eval['points_awarded'];
                    if ($match->is_ai_opponent) {
                        // Player's star hit damages AI rival
                        $match->player2_hp = max(0, $match->player2_hp - $wrongDmg);
                    }
                } else {
                    $match->player1_hp = max(0, $match->player1_hp - ($timedOut ? $timeoutDmg : $wrongDmg));
                }
            } elseif (! $isP1 && $round->p2_correct === null) {
                $round->p2_answer_json = $timedOut ? ['timeout' => true] : ['answer' => $submittedAnswer];
                $round->p2_correct = $eval['is_correct'];
                $round->p2_time_ms = $timeMs;
                $match->last_heartbeat_p2 = now();

                if ($eval['is_correct']) {
                    $match->player2_score += $eval['points_awarded'];
                } else {
                    $match->player2_hp = max(0, $match->player2_hp - ($timedOut ? $timeoutDmg : $wrongDmg));
                }
            }

            // Simulate AI rival response deterministically & fairly when playing vs AI
            if ($match->is_ai_opponent && $round->p2_correct === null) {
                $aiCorrect = (($match->id + $roundNumber) % 3) !== 0; // ~67% friendly accuracy
                $round->p2_answer_json = ['ai' => true];
                $round->p2_correct = $aiCorrect;
                $round->p2_time_ms = 6500;
                if ($aiCorrect) {
                    $match->player2_score += 20;
                } else {
                    $match->player2_hp = max(0, $match->player2_hp - $wrongDmg);
                }
            }

            // Resolve round if both sides answered
            $roundResolved = $round->p1_correct !== null && $round->p2_correct !== null;
            if ($roundResolved) {
                $round->p1_hp_after = $match->player1_hp;
                $round->p2_hp_after = $match->player2_hp;
                $round->resolved_at = now();

                $ko = $match->player1_hp <= 0 || $match->player2_hp <= 0;
                $endOfRounds = $match->current_round >= $match->total_rounds;

                if ($ko || $endOfRounds) {
                    $this->finalizeMatch($match);
                } else {
                    $match->current_round += 1;
                    $match->round_started_at = now();
                }
            }

            $round->save();
            $match->save();

            if ($match->status === 'completed') {
                broadcast(new ArenaMatchCompleted($match->fresh()))->toOthers();
            } else {
                broadcast(new ArenaMatchUpdated($match->fresh()))->toOthers();
            }

            return [
                'evaluation' => $eval,
                'round_resolved' => $roundResolved,
                'match' => $match->fresh(['player1.tier', 'player2.tier', 'rounds.question.category']),
            ];
        });
    }

    public function finalizeMatch(ArenaMatch $match): void
    {
        if ($match->status === 'completed') {
            return;
        }

        $winnerId = null;
        if ($match->player1_hp > $match->player2_hp) {
            $winnerId = $match->player1_id;
        } elseif ($match->player2_hp > $match->player1_hp) {
            $winnerId = $match->player2_id;
        } elseif ($match->player1_score >= $match->player2_score) {
            $winnerId = $match->player1_id;
        } else {
            $winnerId = $match->player2_id;
        }

        $match->status = 'completed';
        $match->winner_id = $winnerId;
        $match->completed_at = now();

        $winBonus = $this->rules->getInt('xp_arena_win_bonus', 60);

        $p1 = User::find($match->player1_id);
        if ($p1) {
            $p1Won = $winnerId === $p1->id;
            $xp = $p1Won ? $winBonus + 20 : 25;
            $this->progression->awardXp(
                $p1,
                $xp,
                'arena_match',
                $p1Won ? 'Won 1v1 Arena Match' : 'Completed 1v1 Arena Match',
                $p1Won ? 20 : 8,
                ['match_id' => $match->id]
            );
            $this->progression->recordArenaOutcome($p1, $p1Won);
        }

        if ($match->player2_id) {
            $p2 = User::find($match->player2_id);
            if ($p2) {
                $p2Won = $winnerId === $p2->id;
                $xp = $p2Won ? $winBonus + 20 : 25;
                $this->progression->awardXp(
                    $p2,
                    $xp,
                    'arena_match',
                    $p2Won ? 'Won 1v1 Arena Match' : 'Completed 1v1 Arena Match',
                    $p2Won ? 20 : 8,
                    ['match_id' => $match->id]
                );
                $this->progression->recordArenaOutcome($p2, $p2Won);
            }
        }
    }

    public function createRematch(ArenaMatch $previous, User $user): ArenaMatch
    {
        if ($previous->player1_id !== $user->id && $previous->player2_id !== $user->id) {
            abort(403, 'Not authorized to rematch.');
        }
        return $this->createOrMatchmake(
            $user,
            $previous->is_ai_opponent ? 'ai' : 'private',
            $previous->friendly_bet_note
        );
    }

    public function buildPublicMatchPayload(ArenaMatch $match): array
    {
        $match->loadMissing(['player1.tier', 'player2.tier', 'rounds.question.category']);

        $currentRoundModel = $match->rounds->firstWhere('round_number', $match->current_round);
        $currentQuestion = $currentRoundModel?->question?->toPublicPayload();

        return [
            'id' => $match->id,
            'invite_code' => $match->invite_code,
            'status' => $match->status,
            'is_ai_opponent' => $match->is_ai_opponent,
            'ai_opponent_name' => $match->ai_opponent_name,
            'current_round' => $match->current_round,
            'total_rounds' => $match->total_rounds,
            'player1_hp' => $match->player1_hp,
            'player2_hp' => $match->player2_hp,
            'player1_score' => $match->player1_score,
            'player2_score' => $match->player2_score,
            'winner_id' => $match->winner_id,
            'friendly_bet_note' => $match->friendly_bet_note,
            'rules' => $match->rules_snapshot_json,
            'round_started_at' => $match->round_started_at?->toIso8601String(),
            'player1' => $match->player1 ? [
                'id' => $match->player1->id,
                'name' => $match->player1->name,
                'xp' => $match->player1->xp,
                'tier' => $match->player1->tier?->name ?? 'Novice',
            ] : null,
            'player2' => $match->player2 ? [
                'id' => $match->player2->id,
                'name' => $match->player2->name,
                'xp' => $match->player2->xp,
                'tier' => $match->player2->tier?->name ?? 'Novice',
            ] : ($match->is_ai_opponent ? [
                'id' => null,
                'name' => $match->ai_opponent_name ?? 'Pippin Owl Rival',
                'xp' => 250,
                'tier' => 'Apprentice',
            ] : null),
            'current_question' => $match->status === 'active' ? $currentQuestion : null,
            'rounds_summary' => $match->rounds->map(fn (ArenaMatchRound $r) => [
                'round_number' => $r->round_number,
                'p1_correct' => $r->p1_correct,
                'p2_correct' => $r->p2_correct,
                'p1_hp_after' => $r->p1_hp_after,
                'p2_hp_after' => $r->p2_hp_after,
                'resolved' => $r->resolved_at !== null,
            ])->values()->all(),
        ];
    }
}
