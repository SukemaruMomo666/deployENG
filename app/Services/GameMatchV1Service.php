<?php

namespace App\Services;

use App\Events\Arena\AnswerSubmitted;
use App\Events\Arena\MatchCompleted;
use App\Events\Arena\MatchStarted;
use App\Events\Arena\OpponentDisconnected;
use App\Events\Arena\OpponentJoined;
use App\Events\Arena\OpponentReconnected;
use App\Events\Arena\PlayerHealthUpdated;
use App\Events\Arena\QuestionStarted;
use App\Events\Arena\RoundCompleted;
use App\Events\Arena\ScoreUpdated;
use App\Models\GameMatch;
use App\Models\LeaderboardEntry;
use App\Models\LeaderboardSeason;
use App\Models\MatchAnswer;
use App\Models\MatchPlayer;
use App\Models\MatchQuestion;
use App\Models\Question;
use App\Models\User;
use App\Models\UserStatistic;
use App\Services\Arena\MatchStateMachine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GameMatchV1Service
{
    public function __construct(
        private GameRuleService $rules,
        private AnswerEvaluationService $evaluator,
        private XpLedgerService $xpLedger,
        private ?MatchStateMachine $fsm = null,
    ) {}

    public function createMatch(User $user, string $mode = 'multiple_choice', bool $isAi = true, ?string $friendlyBetNote = null): GameMatch
    {
        $maxHp = $this->rules->getInt('arena_max_hp', 100);
        $totalRounds = $this->rules->getInt('arena_total_rounds', 5);
        $roundSeconds = $this->rules->getInt('arena_round_seconds', 22);
        $wrongDmg = $this->rules->getInt('arena_wrong_damage', 25);
        $timeoutDmg = $this->rules->getInt('arena_timeout_damage', 20);
        $correctPoints = $this->rules->getInt('arena_correct_points', 20);

        $questions = Question::whereIn('mode', ['multiple_choice', 'vocabulary', 'timed'])
            ->where('is_approved', true)
            ->inRandomOrder()
            ->limit($totalRounds)
            ->pluck('id')
            ->all();

        if (count($questions) === 0) {
            abort(422, 'No approved questions available to start a match.');
        }

        $match = DB::transaction(function () use (
            $user,
            $mode,
            $isAi,
            $friendlyBetNote,
            $maxHp,
            $roundSeconds,
            $wrongDmg,
            $timeoutDmg,
            $correctPoints,
            $questions
        ) {
            $match = GameMatch::create([
                'uuid' => (string) Str::uuid(),
                'invite_code' => strtoupper(Str::random(6)),
                'mode' => $mode,
                'status' => $isAi ? 'in_progress' : 'waiting',
                'is_ai_opponent' => $isAi,
                'ai_opponent_name' => $isAi ? 'Pippin Owl Rival' : null,
                'max_hp' => $maxHp,
                'total_rounds' => count($questions),
                'current_round' => 1,
                'round_seconds' => $roundSeconds,
                'grace_period_seconds' => 30,
                'rules_snapshot_json' => [
                    'max_hp' => $maxHp,
                    'correct_points' => $correctPoints,
                    'wrong_damage' => $wrongDmg,
                    'timeout_damage' => $timeoutDmg,
                    'round_seconds' => $roundSeconds,
                ],
                'friendly_bet_note' => $friendlyBetNote ? trim($friendlyBetNote) : null,
                'started_at' => $isAi ? now() : null,
                'round_started_at' => $isAi ? now() : null,
            ]);

            MatchPlayer::create([
                'game_match_id' => $match->id,
                'user_id' => $user->id,
                'slot' => 1,
                'is_ai' => false,
                'display_name' => $user->name,
                'hp' => $maxHp,
                'score' => 0,
                'result' => 'pending',
                'connection_status' => 'connected',
                'last_heartbeat_at' => now(),
            ]);

            if ($isAi) {
                MatchPlayer::create([
                    'game_match_id' => $match->id,
                    'user_id' => null,
                    'slot' => 2,
                    'is_ai' => true,
                    'display_name' => 'Pippin Owl Rival',
                    'hp' => $maxHp,
                    'score' => 0,
                    'result' => 'pending',
                    'connection_status' => 'connected',
                    'last_heartbeat_at' => now(),
                ]);
            }

            foreach ($questions as $idx => $questionId) {
                MatchQuestion::create([
                    'game_match_id' => $match->id,
                    'question_id' => $questionId,
                    'round_number' => $idx + 1,
                    'started_at' => $idx === 0 && $isAi ? now() : null,
                ]);
            }

            return $match;
        });

        if ($isAi) {
            event(new MatchStarted($match->id, $match->status, (int) $match->total_rounds, (int) $match->round_seconds));
            $firstRound = $match->questions()->with('question')->where('round_number', 1)->first();
            if ($firstRound?->question) {
                event(new QuestionStarted(
                    $match->id,
                    1,
                    $firstRound->question->toPublicPayload(),
                    (int) $match->round_seconds,
                    ($match->round_started_at ?? now())->toIso8601String()
                ));
            }
        }

        return $match->fresh(['players.user.tier', 'questions.question.options']);
    }

    public function joinMatch(GameMatch $match, User $user): GameMatch
    {
        $fsm = $this->fsm ?? app(MatchStateMachine::class);

        $joined = DB::transaction(function () use ($match, $user, $fsm) {
            /** @var GameMatch $lockedMatch */
            $lockedMatch = GameMatch::where('id', $match->id)->lockForUpdate()->firstOrFail();

            $alreadyIn = MatchPlayer::where('game_match_id', $lockedMatch->id)
                ->where('user_id', $user->id)
                ->exists();
            if ($alreadyIn) {
                return ['joined' => false, 'match' => $lockedMatch];
            }

            $fsm->assertTransition($lockedMatch->status, 'countdown');

            MatchPlayer::create([
                'game_match_id' => $lockedMatch->id,
                'user_id' => $user->id,
                'slot' => 2,
                'is_ai' => false,
                'display_name' => $user->name,
                'hp' => $lockedMatch->max_hp,
                'score' => 0,
                'result' => 'pending',
                'connection_status' => 'connected',
                'last_heartbeat_at' => now(),
            ]);

            $lockedMatch->update([
                'status' => 'countdown',
                'countdown_ends_at' => now()->addSeconds(3),
                'round_started_at' => now()->addSeconds(3),
            ]);

            MatchQuestion::where('game_match_id', $lockedMatch->id)
                ->where('round_number', 1)
                ->update(['started_at' => now()->addSeconds(3)]);

            return ['joined' => true, 'match' => $lockedMatch->fresh()];
        });

        $resolved = $joined['match'];
        if ($joined['joined']) {
            event(new OpponentJoined($resolved->id, $user->id, $user->name));
            event(new MatchStarted(
                $resolved->id,
                $resolved->status,
                (int) $resolved->total_rounds,
                (int) $resolved->round_seconds,
                $resolved->countdown_ends_at?->toIso8601String()
            ));

            $firstRound = $resolved->questions()->with('question')->where('round_number', 1)->first();
            if ($firstRound?->question) {
                event(new QuestionStarted(
                    $resolved->id,
                    1,
                    $firstRound->question->toPublicPayload(),
                    (int) $resolved->round_seconds,
                    ($resolved->round_started_at ?? now())->toIso8601String()
                ));
            }
        }

        return $resolved->fresh(['players.user.tier', 'questions.question.options']);
    }

    public function startMatch(GameMatch $match, User $user): GameMatch
    {
        $fsm = $this->fsm ?? app(MatchStateMachine::class);

        $started = DB::transaction(function () use ($match, $user, $fsm) {
            /** @var GameMatch $locked */
            $locked = GameMatch::where('id', $match->id)->lockForUpdate()->firstOrFail();
            $isParticipant = MatchPlayer::where('game_match_id', $locked->id)
                ->where('user_id', $user->id)
                ->exists();
            if (! $isParticipant) {
                abort(403, 'Not a match participant.');
            }

            if ($locked->status === 'in_progress') {
                return ['transitioned' => false, 'match' => $locked];
            }

            $fsm->assertTransition($locked->status, 'in_progress');
            $now = now();
            $locked->update([
                'status' => 'in_progress',
                'started_at' => $locked->started_at ?? $now,
                'round_started_at' => $now,
            ]);

            MatchQuestion::where('game_match_id', $locked->id)
                ->where('round_number', 1)
                ->update(['started_at' => $now]);

            return ['transitioned' => true, 'match' => $locked->fresh()];
        });

        $m = $started['match'];
        if ($started['transitioned']) {
            event(new MatchStarted($m->id, $m->status, (int) $m->total_rounds, (int) $m->round_seconds));
            $firstRound = $m->questions()->with('question')->where('round_number', 1)->first();
            if ($firstRound?->question) {
                event(new QuestionStarted(
                    $m->id,
                    1,
                    $firstRound->question->toPublicPayload(),
                    (int) $m->round_seconds,
                    ($m->round_started_at ?? now())->toIso8601String()
                ));
            }
        }

        return $m->fresh(['players.user.tier', 'questions.question.options']);
    }

    public function submitAnswer(
        GameMatch $match,
        User $user,
        int $roundNumber,
        mixed $submittedAnswer,
        bool $timedOut = false,
        int $timeMs = 0
    ): array {
        return DB::transaction(function () use ($match, $user, $roundNumber, $submittedAnswer, $timedOut, $timeMs) {
            /** @var GameMatch $lockedMatch */
            $lockedMatch = GameMatch::where('id', $match->id)->lockForUpdate()->firstOrFail();

            if ($lockedMatch->status === 'countdown') {
                $lockedMatch->update([
                    'status' => 'in_progress',
                    'started_at' => $lockedMatch->started_at ?? now(),
                    'round_started_at' => $lockedMatch->round_started_at ?? now(),
                ]);
            }

            if (! in_array($lockedMatch->status, ['active', 'in_progress'], true)) {
                abort(422, 'Match is not active.');
            }

            if ($roundNumber !== (int) $lockedMatch->current_round) {
                abort(422, 'Submitted round does not match the current active round.');
            }

            $player = MatchPlayer::where('game_match_id', $lockedMatch->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();
            if (! $player) {
                abort(403, 'You are not a participant in this match.');
            }

            $matchQuestion = MatchQuestion::where('game_match_id', $lockedMatch->id)
                ->where('round_number', $roundNumber)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = MatchAnswer::where('match_question_id', $matchQuestion->id)
                ->where('match_player_id', $player->id)
                ->first();
            if ($existing) {
                abort(422, 'You already answered this round.');
            }

            // Server timer authority check
            $roundDeadlineMs = ((int) $lockedMatch->round_seconds * 1000) + 3000;
            if (! $timedOut && $timeMs > $roundDeadlineMs) {
                $timedOut = true;
            }
            if (! $timedOut && $lockedMatch->round_started_at && now()->diffInSeconds($lockedMatch->round_started_at, false) < -((int) $lockedMatch->round_seconds + 3)) {
                $timedOut = true;
            }

            $question = $matchQuestion->question()->with('options')->firstOrFail();
            $rules = $lockedMatch->rules_snapshot_json ?? [];
            $wrongDmg = (int) ($rules['wrong_damage'] ?? 25);
            $timeoutDmg = (int) ($rules['timeout_damage'] ?? 20);
            $correctBase = (int) ($rules['correct_points'] ?? 20);

            $eval = $this->evaluator->evaluate($question, $submittedAnswer, $timeMs, $timedOut);
            $serverPoints = $eval['is_correct']
                ? max($correctBase, (int) $eval['points_awarded'])
                : 0;

            $hpDelta = 0;
            if ($eval['is_correct']) {
                $player->score += $serverPoints;
                $player->correct_count += 1;
            } else {
                $hpDelta = -($timedOut ? $timeoutDmg : $wrongDmg);
                $player->hp = max(0, $player->hp + $hpDelta);
                $player->wrong_count += 1;
            }
            $player->connection_status = 'connected';
            $player->disconnected_at = null;
            $player->last_heartbeat_at = now();
            $player->save();

            $opponent = MatchPlayer::where('game_match_id', $lockedMatch->id)
                ->where('id', '!=', $player->id)
                ->lockForUpdate()
                ->first();

            if ($eval['is_correct'] && $opponent && $opponent->is_ai) {
                $opponent->hp = max(0, $opponent->hp - $wrongDmg);
            }

            MatchAnswer::create([
                'game_match_id' => $lockedMatch->id,
                'match_question_id' => $matchQuestion->id,
                'match_player_id' => $player->id,
                'user_id' => $user->id,
                'submitted_answer_json' => $timedOut ? ['timeout' => true] : ['value' => $submittedAnswer],
                'is_correct' => $eval['is_correct'],
                'points_awarded' => $serverPoints,
                'hp_delta' => $hpDelta,
                'response_time_ms' => max(0, $timeMs),
                'timed_out' => $timedOut,
            ]);

            event(new AnswerSubmitted($lockedMatch->id, $roundNumber, $player->id, $user->id, $timedOut));

            if ($opponent && $opponent->is_ai) {
                $aiCorrect = (($lockedMatch->id + $roundNumber) % 3) !== 0;
                $aiPoints = $aiCorrect ? $correctBase : 0;
                $aiHpDelta = $aiCorrect ? 0 : -$wrongDmg;

                if ($aiCorrect) {
                    $opponent->score += $aiPoints;
                    $opponent->correct_count += 1;
                } else {
                    $opponent->hp = max(0, $opponent->hp + $aiHpDelta);
                    $opponent->wrong_count += 1;
                }
                $opponent->save();

                MatchAnswer::firstOrCreate(
                    [
                        'match_question_id' => $matchQuestion->id,
                        'match_player_id' => $opponent->id,
                    ],
                    [
                        'game_match_id' => $lockedMatch->id,
                        'user_id' => null,
                        'submitted_answer_json' => ['ai' => true],
                        'is_correct' => $aiCorrect,
                        'points_awarded' => $aiPoints,
                        'hp_delta' => $aiHpDelta,
                        'response_time_ms' => 4500,
                        'timed_out' => false,
                    ]
                );
            } elseif ($opponent) {
                $opponent->save();
            }

            $roundAnswers = MatchAnswer::where('match_question_id', $matchQuestion->id)->get();
            $playerCount = MatchPlayer::where('game_match_id', $lockedMatch->id)->count();
            $allAnswered = $roundAnswers->count() >= $playerCount;
            $anyoneKnockedOut = MatchPlayer::where('game_match_id', $lockedMatch->id)->where('hp', '<=', 0)->exists();

            if ($allAnswered || $anyoneKnockedOut) {
                $matchQuestion->update(['ended_at' => now()]);
                $playersNow = MatchPlayer::where('game_match_id', $lockedMatch->id)->orderBy('slot')->get();

                event(new PlayerHealthUpdated(
                    $lockedMatch->id,
                    $roundNumber,
                    $playersNow->map(fn ($p) => ['player_id' => $p->id, 'user_id' => $p->user_id, 'hp' => (int) $p->hp])->values()->all()
                ));
                event(new ScoreUpdated(
                    $lockedMatch->id,
                    $roundNumber,
                    $playersNow->map(fn ($p) => ['player_id' => $p->id, 'user_id' => $p->user_id, 'score' => (int) $p->score])->values()->all()
                ));
                event(new RoundCompleted(
                    $lockedMatch->id,
                    $roundNumber,
                    (string) $eval['correct_answer_display'],
                    (string) $eval['explanation'],
                    $roundAnswers->map(fn ($a) => [
                        'player_id' => $a->match_player_id,
                        'user_id' => $a->user_id,
                        'is_correct' => (bool) $a->is_correct,
                        'points_awarded' => (int) $a->points_awarded,
                    ])->values()->all()
                ));

                if ($anyoneKnockedOut || $roundNumber >= $lockedMatch->total_rounds) {
                    $this->finalizeLockedMatch($lockedMatch);
                } else {
                    $nextRoundNumber = $roundNumber + 1;
                    $now = now();
                    $lockedMatch->update([
                        'current_round' => $nextRoundNumber,
                        'round_started_at' => $now,
                    ]);
                    $nextMq = MatchQuestion::with('question')
                        ->where('game_match_id', $lockedMatch->id)
                        ->where('round_number', $nextRoundNumber)
                        ->first();
                    if ($nextMq) {
                        $nextMq->update(['started_at' => $now]);
                        if ($nextMq->question) {
                            event(new QuestionStarted(
                                $lockedMatch->id,
                                $nextRoundNumber,
                                $nextMq->question->toPublicPayload(),
                                (int) $lockedMatch->round_seconds,
                                $now->toIso8601String()
                            ));
                        }
                    }
                }
            }

            return [
                'evaluation' => array_merge($eval, ['points_awarded' => $serverPoints]),
                'round_finished' => $allAnswered || $anyoneKnockedOut,
                'match' => $lockedMatch->fresh(['players.user.tier', 'questions.question.options', 'winner']),
            ];
        });
    }

    public function heartbeat(GameMatch $match, User $user, ?string $connectionToken = null): array
    {
        return DB::transaction(function () use ($match, $user, $connectionToken) {
            /** @var GameMatch $locked */
            $locked = GameMatch::where('id', $match->id)->lockForUpdate()->firstOrFail();

            $player = MatchPlayer::where('game_match_id', $locked->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();
            if (! $player) {
                abort(403, 'Not a match participant.');
            }

            $replacedDuplicate = filled($connectionToken)
                && filled($player->connection_token)
                && $player->connection_token !== $connectionToken;

            $wasDisconnected = $player->connection_status === 'disconnected';
            $player->connection_status = 'connected';
            $player->disconnected_at = null;
            if (filled($connectionToken)) {
                $player->connection_token = $connectionToken;
            }
            $player->last_heartbeat_at = now();
            $player->save();

            if ($wasDisconnected) {
                event(new OpponentReconnected($locked->id, $user->id, $user->name));
            }

            // Check if human opponent timed out past grace period
            if (! $locked->is_ai_opponent && in_array($locked->status, ['countdown', 'in_progress'], true)) {
                $opponent = MatchPlayer::where('game_match_id', $locked->id)
                    ->where('id', '!=', $player->id)
                    ->where('is_ai', false)
                    ->lockForUpdate()
                    ->first();

                $grace = max(10, (int) ($locked->grace_period_seconds ?? 30));
                if (
                    $opponent
                    && $opponent->connection_status === 'disconnected'
                    && $opponent->disconnected_at
                    && $opponent->disconnected_at->copy()->addSeconds($grace)->isPast()
                ) {
                    $this->abandonMatchFor($locked, $opponent, $player);
                }
            }

            return [
                'replaced_duplicate' => $replacedDuplicate,
                'reconnected' => $wasDisconnected,
                'match' => $locked->fresh(['players.user.tier', 'questions.question.options', 'winner']),
            ];
        });
    }

    public function disconnect(GameMatch $match, User $user): GameMatch
    {
        return DB::transaction(function () use ($match, $user) {
            /** @var GameMatch $locked */
            $locked = GameMatch::where('id', $match->id)->lockForUpdate()->firstOrFail();
            $player = MatchPlayer::where('game_match_id', $locked->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $player) {
                abort(403, 'Not a match participant.');
            }

            if ($player->connection_status !== 'disconnected') {
                $player->update([
                    'connection_status' => 'disconnected',
                    'disconnected_at' => now(),
                ]);

                event(new OpponentDisconnected(
                    $locked->id,
                    $user->id,
                    $user->name,
                    (int) ($locked->grace_period_seconds ?? 30)
                ));
            }

            return $locked->fresh(['players.user.tier', 'questions.question.options', 'winner']);
        });
    }

    public function cancelMatch(GameMatch $match, User $user): GameMatch
    {
        $fsm = $this->fsm ?? app(MatchStateMachine::class);

        return DB::transaction(function () use ($match, $user, $fsm) {
            /** @var GameMatch $locked */
            $locked = GameMatch::where('id', $match->id)->lockForUpdate()->firstOrFail();
            $isParticipant = MatchPlayer::where('game_match_id', $locked->id)
                ->where('user_id', $user->id)
                ->exists();
            if (! $isParticipant && $user->role !== 'admin') {
                abort(403, 'Not a match participant.');
            }

            $fsm->assertTransition($locked->status, 'cancelled');
            $locked->update([
                'status' => 'cancelled',
                'ended_at' => now(),
            ]);

            return $locked->fresh(['players.user.tier', 'questions.question.options']);
        });
    }

    public function completeMatch(GameMatch $match): GameMatch
    {
        return DB::transaction(function () use ($match) {
            /** @var GameMatch $lockedMatch */
            $lockedMatch = GameMatch::where('id', $match->id)->lockForUpdate()->firstOrFail();

            return $this->finalizeLockedMatch($lockedMatch);
        });
    }

    private function abandonMatchFor(GameMatch $lockedMatch, MatchPlayer $disconnected, MatchPlayer $winner): GameMatch
    {
        if (in_array($lockedMatch->status, ['completed', 'abandoned', 'cancelled'], true)) {
            return $lockedMatch;
        }

        $winner->result = 'win';
        $winner->xp_earned = $this->rules->getInt('xp_arena_win', 80);
        $winner->save();

        $disconnected->result = 'abandoned';
        $disconnected->xp_earned = 0;
        $disconnected->save();

        if ($winner->user_id && ($winnerUser = User::find($winner->user_id))) {
            $this->xpLedger->grant(
                $winnerUser,
                "game_match:{$lockedMatch->id}:player:{$winnerUser->id}:reward",
                (int) $winner->xp_earned,
                'arena_match',
                $lockedMatch->id,
                '1v1 Arena (opponent disconnected)',
                20,
                ['match_id' => $lockedMatch->id, 'result' => 'win', 'abandoned' => true]
            );
            UserStatistic::firstOrCreate(['user_id' => $winnerUser->id])->increment('matches_played');
            UserStatistic::where('user_id', $winnerUser->id)->increment('matches_won');
        }

        if ($disconnected->user_id && ($loserUser = User::find($disconnected->user_id))) {
            UserStatistic::firstOrCreate(['user_id' => $loserUser->id])->increment('matches_played');
            UserStatistic::where('user_id', $loserUser->id)->increment('matches_lost');
        }

        $lockedMatch->update([
            'status' => 'abandoned',
            'winner_user_id' => $winner->user_id,
            'abandoned_by_user_id' => $disconnected->user_id,
            'ended_at' => now(),
            'reward_idempotency_key' => "game_match:{$lockedMatch->id}:finalize",
        ]);

        event(new MatchCompleted(
            $lockedMatch->id,
            'abandoned',
            $winner->user_id,
            ['abandoned_by_user_id' => $disconnected->user_id]
        ));

        return $lockedMatch;
    }

    private function finalizeLockedMatch(GameMatch $lockedMatch): GameMatch
    {
        if (in_array($lockedMatch->status, ['completed', 'abandoned'], true) && $lockedMatch->reward_idempotency_key !== null) {
            return $lockedMatch->fresh(['players.user.tier', 'questions.question.options', 'winner']);
        }

        $players = MatchPlayer::where('game_match_id', $lockedMatch->id)
            ->orderBy('slot')
            ->lockForUpdate()
            ->get();

        $p1 = $players->firstWhere('slot', 1);
        $p2 = $players->firstWhere('slot', 2);

        $winnerUserId = null;
        if ($p1 && $p2) {
            $p1Power = ($p1->hp * 1000) + $p1->score;
            $p2Power = ($p2->hp * 1000) + $p2->score;

            if ($p1Power > $p2Power) {
                $p1->result = 'win';
                $p2->result = 'loss';
                $winnerUserId = $p1->user_id;
            } elseif ($p2Power > $p1Power) {
                $p1->result = 'loss';
                $p2->result = 'win';
                $winnerUserId = $p2->user_id;
            } else {
                $p1->result = 'draw';
                $p2->result = 'draw';
            }
        }

        $winXp = $this->rules->getInt('xp_arena_win', 80);
        $lossXp = $this->rules->getInt('xp_arena_loss', 25);
        $drawXp = (int) round(($winXp + $lossXp) / 2);

        $lbSeason = LeaderboardSeason::where('is_active', true)->latest('id')->first();

        foreach ($players as $player) {
            $xp = match ($player->result) {
                'win' => $winXp,
                'draw' => $drawXp,
                default => $lossXp,
            };
            $player->xp_earned = $player->is_ai ? 0 : $xp;
            $player->save();

            if (! $player->is_ai && $player->user_id) {
                $user = User::find($player->user_id);
                if ($user) {
                    $this->xpLedger->grant(
                        $user,
                        "game_match:{$lockedMatch->id}:player:{$user->id}:reward",
                        $xp,
                        'arena_match',
                        $lockedMatch->id,
                        "1v1 Arena ({$player->result})",
                        $player->result === 'win' ? 20 : 5,
                        ['match_id' => $lockedMatch->id, 'result' => $player->result]
                    );

                    $stat = UserStatistic::firstOrCreate(['user_id' => $user->id]);
                    $stat->increment('matches_played');
                    if ($player->result === 'win') {
                        $stat->increment('matches_won');
                    } elseif ($player->result === 'loss') {
                        $stat->increment('matches_lost');
                    } else {
                        $stat->increment('matches_drawn');
                    }

                    if ($lbSeason) {
                        $entry = LeaderboardEntry::firstOrCreate(
                            ['leaderboard_season_id' => $lbSeason->id, 'user_id' => $user->id],
                            ['tier_id' => $user->current_tier_id]
                        );
                        if ($player->result === 'win') {
                            $entry->increment('wins');
                        } elseif ($player->result === 'loss') {
                            $entry->increment('losses');
                        } else {
                            $entry->increment('draws');
                        }
                    }

                    $prog = app(ProgressionService::class);
                    $prog->incrementQuestProgress($user, 'arena_match', 1);
                    if ($player->result === 'win') {
                        $prog->incrementQuestProgress($user, 'arena_win', 1);
                    }
                    $unlocked = [];
                    $prog->evaluateMilestones($user->fresh('tier'), $unlocked);
                }
            }
        }

        $lockedMatch->update([
            'status' => 'completed',
            'winner_user_id' => $winnerUserId,
            'ended_at' => $lockedMatch->ended_at ?? now(),
            'reward_idempotency_key' => "game_match:{$lockedMatch->id}:finalize",
        ]);

        event(new MatchCompleted(
            $lockedMatch->id,
            'completed',
            $winnerUserId,
            [
                'players' => $players->map(fn ($p) => [
                    'user_id' => $p->user_id,
                    'display_name' => $p->display_name,
                    'hp' => (int) $p->hp,
                    'score' => (int) $p->score,
                    'result' => $p->result,
                    'xp_earned' => (int) $p->xp_earned,
                ])->values()->all(),
            ]
        ));

        return $lockedMatch->fresh(['players.user.tier', 'questions.question.options', 'winner']);
    }
}
