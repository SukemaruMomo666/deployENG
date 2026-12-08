<?php

namespace App\Services\Arena;

use App\Events\Arena\MatchFound;
use App\Events\Arena\MatchStarted;
use App\Events\Arena\OpponentJoined;
use App\Events\Arena\QuestionStarted;
use App\Models\GameMatch;
use App\Models\MatchInvitation;
use App\Models\MatchPlayer;
use App\Models\MatchQuestion;
use App\Models\MatchmakingQueue;
use App\Models\Question;
use App\Models\User;
use App\Services\GameRuleService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MatchmakingService
{
    public function __construct(
        private GameRuleService $rules,
    ) {}

    public function findActiveMatchForUser(User $user): ?GameMatch
    {
        return GameMatch::with(['players.user.tier', 'questions.question.options'])
            ->whereIn('status', MatchStateMachine::ACTIVE_STATES)
            ->whereHas('players', fn ($q) => $q->where('user_id', $user->id))
            ->latest('id')
            ->first();
    }

    public function quickMatch(
        User $user,
        string $mode = 'multiple_choice',
        string $languageLevel = 'intermediate'
    ): array {
        $existing = $this->findActiveMatchForUser($user);
        if ($existing) {
            return [
                'queued' => false,
                'already_in_match' => true,
                'match' => $existing,
            ];
        }

        return DB::transaction(function () use ($user, $mode, $languageLevel) {
            $opponentQueue = MatchmakingQueue::where('status', 'searching')
                ->where('user_id', '!=', $user->id)
                ->where('mode', $mode)
                ->orderBy('queued_at')
                ->lockForUpdate()
                ->first();

            if (! $opponentQueue) {
                $opponentQueue = MatchmakingQueue::where('status', 'searching')
                    ->where('user_id', '!=', $user->id)
                    ->orderBy('queued_at')
                    ->lockForUpdate()
                    ->first();
            }

            if ($opponentQueue && $opponentQueue->user) {
                $opponent = $opponentQueue->user;

                // Double-check neither player slipped into an active match
                if ($this->findActiveMatchForUser($opponent) === null) {
                    $match = $this->spawnHumanMatch($opponent, $user, $mode);

                    $opponentQueue->update([
                        'status' => 'matched',
                        'matched_game_match_id' => $match->id,
                    ]);

                    MatchmakingQueue::updateOrCreate(
                        ['user_id' => $user->id],
                        [
                            'mode' => $mode,
                            'language_level' => $languageLevel,
                            'status' => 'matched',
                            'queued_at' => now(),
                            'matched_game_match_id' => $match->id,
                        ]
                    );

                    $this->dispatchMatchCreationEvents($match, $opponent, $user);

                    return [
                        'queued' => false,
                        'already_in_match' => false,
                        'match' => $match->fresh(['players.user.tier', 'questions.question.options']),
                    ];
                }
            }

            $entry = MatchmakingQueue::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'mode' => $mode,
                    'language_level' => $languageLevel,
                    'status' => 'searching',
                    'queued_at' => now(),
                    'matched_game_match_id' => null,
                ]
            );

            return [
                'queued' => true,
                'already_in_match' => false,
                'queue_entry' => $entry,
                'match' => null,
            ];
        });
    }

    public function cancelQueue(User $user): bool
    {
        return MatchmakingQueue::where('user_id', $user->id)
            ->where('status', 'searching')
            ->delete() > 0;
    }

    public function createInvitation(
        User $inviter,
        ?int $inviteeId = null,
        string $mode = 'multiple_choice',
        ?string $note = null,
        int $expiresInMinutes = 10
    ): MatchInvitation {
        if ($inviteeId !== null && $inviteeId === $inviter->id) {
            abort(422, 'You cannot invite yourself to a match.');
        }

        if ($this->findActiveMatchForUser($inviter)) {
            abort(422, 'Finish or cancel your active match before creating an invitation.');
        }

        return MatchInvitation::create([
            'uuid' => (string) Str::uuid(),
            'inviter_id' => $inviter->id,
            'invitee_id' => $inviteeId,
            'invite_code' => strtoupper(Str::random(6)),
            'mode' => $mode,
            'status' => 'pending',
            'friendly_bet_note' => $note ? trim($note) : null,
            'expires_at' => now()->addMinutes(max(1, $expiresInMinutes)),
        ]);
    }

    public function acceptInvitation(User $accepter, string $code): GameMatch
    {
        return DB::transaction(function () use ($accepter, $code) {
            /** @var MatchInvitation|null $inv */
            $inv = MatchInvitation::where('invite_code', strtoupper(trim($code)))
                ->lockForUpdate()
                ->first();

            if (! $inv) {
                abort(404, 'Match invitation not found.');
            }

            if ($inv->inviter_id === $accepter->id) {
                abort(422, 'You cannot accept your own invitation.');
            }

            if ($inv->invitee_id !== null && $inv->invitee_id !== $accepter->id) {
                abort(403, 'This invitation was issued to another player.');
            }

            if ($inv->status !== 'pending') {
                abort(422, 'This invitation is no longer pending.');
            }

            if ($inv->expires_at->isPast()) {
                $inv->update(['status' => 'expired']);
                abort(422, 'This match invitation has expired.');
            }

            $inviter = User::findOrFail($inv->inviter_id);
            if ($this->findActiveMatchForUser($inviter) || $this->findActiveMatchForUser($accepter)) {
                abort(422, 'One of the players already has an active match.');
            }

            $match = $this->spawnHumanMatch($inviter, $accepter, $inv->mode, $inv->friendly_bet_note);

            $inv->update([
                'status' => 'accepted',
                'invitee_id' => $accepter->id,
                'game_match_id' => $match->id,
                'accepted_at' => now(),
            ]);

            $this->dispatchMatchCreationEvents($match, $inviter, $accepter);

            return $match->fresh(['players.user.tier', 'questions.question.options']);
        });
    }

    public function spawnHumanMatch(
        User $player1,
        User $player2,
        string $mode = 'multiple_choice',
        ?string $friendlyBetNote = null
    ): GameMatch {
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
            abort(422, 'No approved questions available to create a match.');
        }

        $match = GameMatch::create([
            'uuid' => (string) Str::uuid(),
            'invite_code' => strtoupper(Str::random(6)),
            'mode' => $mode,
            'status' => 'countdown',
            'is_ai_opponent' => false,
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
            'friendly_bet_note' => $friendlyBetNote,
            'countdown_ends_at' => now()->addSeconds(3),
            'round_started_at' => now()->addSeconds(3),
        ]);

        MatchPlayer::create([
            'game_match_id' => $match->id,
            'user_id' => $player1->id,
            'slot' => 1,
            'is_ai' => false,
            'display_name' => $player1->name,
            'hp' => $maxHp,
            'score' => 0,
            'result' => 'pending',
            'connection_status' => 'connected',
            'last_heartbeat_at' => now(),
        ]);

        MatchPlayer::create([
            'game_match_id' => $match->id,
            'user_id' => $player2->id,
            'slot' => 2,
            'is_ai' => false,
            'display_name' => $player2->name,
            'hp' => $maxHp,
            'score' => 0,
            'result' => 'pending',
            'connection_status' => 'connected',
            'last_heartbeat_at' => now(),
        ]);

        foreach ($questions as $idx => $questionId) {
            MatchQuestion::create([
                'game_match_id' => $match->id,
                'question_id' => $questionId,
                'round_number' => $idx + 1,
                'started_at' => $idx === 0 ? now()->addSeconds(3) : null,
            ]);
        }

        return $match;
    }

    private function dispatchMatchCreationEvents(GameMatch $match, User $player1, User $player2): void
    {
        event(new MatchFound($player1->id, $match->id, $match->mode, $player2->name, $match->status));
        event(new MatchFound($player2->id, $match->id, $match->mode, $player1->name, $match->status));
        event(new OpponentJoined($match->id, $player2->id, $player2->name));
        event(new MatchStarted(
            $match->id,
            $match->status,
            (int) $match->total_rounds,
            (int) $match->round_seconds,
            $match->countdown_ends_at?->toIso8601String()
        ));

        $firstRound = $match->questions()->with('question.options')->where('round_number', 1)->first();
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
}
