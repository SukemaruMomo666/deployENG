<?php

namespace Tests\Feature\V1;

use App\Events\Arena\AnswerSubmitted;
use App\Events\Arena\MatchCompleted;
use App\Events\Arena\MatchFound;
use App\Events\Arena\MatchStarted;
use App\Events\Arena\OpponentDisconnected;
use App\Events\Arena\OpponentJoined;
use App\Events\Arena\OpponentReconnected;
use App\Events\Arena\PlayerHealthUpdated;
use App\Events\Arena\QuestionStarted;
use App\Events\Arena\RoundCompleted;
use App\Events\Arena\ScoreUpdated;
use App\Models\GameMatch;
use App\Models\MatchInvitation;
use App\Models\MatchPlayer;
use App\Models\MatchQuestion;
use App\Models\User;
use App\Models\XpTransaction;
use App\Services\Arena\MatchStateMachine;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;

class V1MultiplayerArenaTest extends TestCase
{
    use RefreshDatabase;

    private User $learner;
    private User $rival;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->learner = User::where('email', 'learner@englisharena.test')->firstOrFail();
        $this->rival = User::where('email', 'rival@englisharena.test')->firstOrFail();
    }

    public function test_quick_match_pairs_two_users_prevents_self_and_duplicate_matches_and_broadcasts_events(): void
    {
        Event::fake();

        // Learner queues first -> stays searching
        $q1 = $this->actingAs($this->learner)
            ->postJson('/api/v1/matches/queue', ['mode' => 'multiple_choice'])
            ->assertOk()
            ->assertJsonPath('queued', true)
            ->assertJsonPath('match', null);

        // Same user queuing again does NOT match with self
        $this->actingAs($this->learner)
            ->postJson('/api/v1/matches/queue', ['mode' => 'multiple_choice'])
            ->assertOk()
            ->assertJsonPath('queued', true)
            ->assertJsonPath('match', null);

        // Rival queues -> immediate 1v1 match spawned
        $q2 = $this->actingAs($this->rival)
            ->postJson('/api/v1/matches/queue', ['mode' => 'multiple_choice'])
            ->assertCreated()
            ->assertJsonPath('queued', false)
            ->assertJsonPath('already_in_match', false);

        $matchId = (int) $q2->json('match.id');
        $this->assertGreaterThan(0, $matchId);
        $this->assertSame('countdown', $q2->json('match.status'));
        $this->assertFalse((bool) $q2->json('match.is_ai_opponent'));
        $this->assertCount(2, $q2->json('match.players'));

        // Active question must NEVER leak correct_answer or explanation prematurely
        $this->assertArrayNotHasKey('correct_answer_json', $q2->json('match.current_question') ?? []);
        $this->assertArrayNotHasKey('explanation', $q2->json('match.current_question') ?? []);
        $this->assertEmpty($q2->json('match.completed_rounds'));

        // Re-queuing while already in an active match returns the active match (no duplicate)
        $dup = $this->actingAs($this->learner)
            ->postJson('/api/v1/matches/queue', ['mode' => 'multiple_choice'])
            ->assertOk()
            ->assertJsonPath('queued', false)
            ->assertJsonPath('already_in_match', true);
        $this->assertSame($matchId, (int) $dup->json('match.id'));

        Event::assertDispatched(MatchFound::class, 2);
        Event::assertDispatched(OpponentJoined::class);
        Event::assertDispatched(MatchStarted::class);
        Event::assertDispatched(QuestionStarted::class, function (QuestionStarted $e) use ($matchId) {
            return $e->matchId === $matchId
                && $e->roundNumber === 1
                && ! array_key_exists('correct_answer_json', $e->questionPayload)
                && ! array_key_exists('explanation', $e->questionPayload);
        });
    }

    public function test_queue_cancellation_and_invitation_lifecycle(): void
    {
        // Queue & cancel
        $this->actingAs($this->learner)
            ->postJson('/api/v1/matches/queue', ['mode' => 'multiple_choice'])
            ->assertOk()
            ->assertJsonPath('queued', true);

        $this->actingAs($this->learner)
            ->deleteJson('/api/v1/matches/queue')
            ->assertOk()
            ->assertJsonPath('cancelled', true);

        // Self-invite blocked
        $this->actingAs($this->learner)
            ->postJson('/api/v1/matches/invitations', [
                'mode' => 'multiple_choice',
                'invitee_id' => $this->learner->id,
            ])
            ->assertUnprocessable();

        // Create expired invitation -> accept rejected
        $expired = MatchInvitation::create([
            'uuid' => (string) Str::uuid(),
            'invite_code' => 'EXP999',
            'inviter_id' => $this->learner->id,
            'invitee_id' => $this->rival->id,
            'mode' => 'multiple_choice',
            'status' => 'pending',
            'expires_at' => now()->subMinute(),
        ]);

        $this->actingAs($this->rival)
            ->postJson("/api/v1/matches/invitations/{$expired->invite_code}/accept")
            ->assertUnprocessable();

        // Create valid invitation -> accept starts human 1v1 match
        $invRes = $this->actingAs($this->learner)
            ->postJson('/api/v1/matches/invitations', [
                'mode' => 'multiple_choice',
                'invitee_id' => $this->rival->id,
                'friendly_bet_note' => 'Grammar bragging rights!',
                'expires_in_minutes' => 10,
            ])
            ->assertCreated();

        $code = $invRes->json('invitation.invite_code');

        // Self-accept rejected
        $this->actingAs($this->learner)
            ->postJson("/api/v1/matches/invitations/{$code}/accept")
            ->assertUnprocessable();

        // Rival accepts
        $accepted = $this->actingAs($this->rival)
            ->postJson("/api/v1/matches/invitations/{$code}/accept")
            ->assertOk();

        $this->assertSame('countdown', $accepted->json('match.status'));
        $this->assertSame('Grammar bragging rights!', $accepted->json('match.friendly_bet_note'));
    }

    public function test_fsm_transitions_and_non_participant_authorization(): void
    {
        $fsm = app(MatchStateMachine::class);
        $this->assertTrue($fsm->canTransition('waiting', 'matched'));
        $this->assertTrue($fsm->canTransition('matched', 'countdown'));
        $this->assertTrue($fsm->canTransition('countdown', 'in_progress'));
        $this->assertTrue($fsm->canTransition('in_progress', 'completed'));
        $this->assertFalse($fsm->canTransition('completed', 'in_progress'));
        $this->assertFalse($fsm->canTransition('abandoned', 'cancelled'));

        // Waiting room cancellation works, and active match blocks non-participant outsiders
        $room = $this->actingAs($this->learner)
            ->postJson('/api/v1/matches', [
                'opponent' => 'human',
                'mode' => 'multiple_choice',
            ])
            ->assertCreated();

        $matchId = (int) $room->json('match.id');
        $outsider = User::factory()->create(['role' => 'learner']);

        // Non-participant cannot start or cancel someone else's room
        $this->actingAs($outsider)
            ->postJson("/api/v1/matches/{$matchId}/start")
            ->assertForbidden();

        $this->actingAs($outsider)
            ->postJson("/api/v1/matches/{$matchId}/cancel")
            ->assertForbidden();

        $this->actingAs($this->learner)
            ->postJson("/api/v1/matches/{$matchId}/cancel")
            ->assertOk()
            ->assertJsonPath('match.status', 'cancelled');

        // Cannot start a cancelled match
        $this->actingAs($this->learner)
            ->postJson("/api/v1/matches/{$matchId}/start")
            ->assertUnprocessable();

        // Active human 1v1 match also blocks outsider from viewing
        $this->actingAs($this->learner)->postJson('/api/v1/matches/queue', ['mode' => 'multiple_choice'])->assertOk();
        $paired = $this->actingAs($this->rival)->postJson('/api/v1/matches/queue', ['mode' => 'multiple_choice'])->assertCreated();
        $activeId = (int) $paired->json('match.id');

        $this->actingAs($outsider)
            ->getJson("/api/v1/matches/{$activeId}")
            ->assertForbidden();
    }

    public function test_two_players_complete_full_battle_with_real_time_events_and_idempotent_xp(): void
    {
        Event::fake();

        $this->actingAs($this->learner)->postJson('/api/v1/matches/queue', ['mode' => 'multiple_choice'])->assertOk();
        $paired = $this->actingAs($this->rival)->postJson('/api/v1/matches/queue', ['mode' => 'multiple_choice'])->assertCreated();
        $matchId = (int) $paired->json('match.id');

        // Start match from countdown -> in_progress
        $started = $this->actingAs($this->learner)
            ->postJson("/api/v1/matches/{$matchId}/start")
            ->assertOk()
            ->assertJsonPath('match.status', 'in_progress');

        $totalRounds = (int) $started->json('match.total_rounds');
        $matchQuestions = MatchQuestion::with('question')
            ->where('game_match_id', $matchId)
            ->orderBy('round_number')
            ->get();

        // Play through all rounds until completed (learner answers right, rival answers wrong -> learner wins)
        foreach ($matchQuestions as $idx => $mq) {
            $roundNumber = (int) $mq->round_number;
            $correctIdx = (int) ($mq->question->correct_answer_json['index'] ?? 0);
            $wrongIdx = $correctIdx === 0 ? 1 : 0;

            $firstAnswer = $this->actingAs($this->learner)
                ->postJson("/api/v1/matches/{$matchId}/answers", [
                    'round_number' => $roundNumber,
                    'answer' => ['index' => $correctIdx],
                    'response_time_ms' => 1800,
                ])
                ->assertOk()
                ->assertJsonPath('round_finished', false);

            // Duplicate answer on same round by learner must fail
            $this->actingAs($this->learner)
                ->postJson("/api/v1/matches/{$matchId}/answers", [
                    'round_number' => $roundNumber,
                    'answer' => ['index' => $correctIdx],
                    'response_time_ms' => 1900,
                ])
                ->assertUnprocessable();

            $secondAnswer = $this->actingAs($this->rival)
                ->postJson("/api/v1/matches/{$matchId}/answers", [
                    'round_number' => $roundNumber,
                    'answer' => ['index' => $wrongIdx],
                    'response_time_ms' => 2400,
                ])
                ->assertOk()
                ->assertJsonPath('round_finished', true);

            if ($secondAnswer->json('match.status') === 'completed') {
                break;
            }
        }

        $final = $this->actingAs($this->learner)
            ->getJson("/api/v1/matches/{$matchId}")
            ->assertOk();

        $this->assertSame('completed', $final->json('match.status'));
        $this->assertSame($this->learner->id, (int) $final->json('match.winner_user_id'));
        $this->assertNotEmpty($final->json('match.completed_rounds'));

        Event::assertDispatched(AnswerSubmitted::class);
        Event::assertDispatched(PlayerHealthUpdated::class);
        Event::assertDispatched(ScoreUpdated::class);
        Event::assertDispatched(RoundCompleted::class);
        Event::assertDispatched(MatchCompleted::class);

        // Reward idempotency: learner got exactly 1 win XP transaction for this match
        $winTxCount = XpTransaction::where('user_id', $this->learner->id)
            ->where('source_type', 'arena_match')
            ->where('source_id', $matchId)
            ->count();
        $this->assertSame(1, $winTxCount);

        // Calling complete again must not double-grant XP
        $this->actingAs($this->learner)
            ->postJson("/api/v1/matches/{$matchId}/complete")
            ->assertOk();
        $this->assertSame(
            1,
            XpTransaction::where('user_id', $this->learner->id)
                ->where('source_type', 'arena_match')
                ->where('source_id', $matchId)
                ->count()
        );
    }

    public function test_disconnect_reconnect_duplicate_connection_and_grace_period_abandonment(): void
    {
        Event::fake();

        $this->actingAs($this->learner)->postJson('/api/v1/matches/queue', ['mode' => 'multiple_choice'])->assertOk();
        $paired = $this->actingAs($this->rival)->postJson('/api/v1/matches/queue', ['mode' => 'multiple_choice'])->assertCreated();
        $matchId = (int) $paired->json('match.id');

        $this->actingAs($this->learner)->postJson("/api/v1/matches/{$matchId}/start")->assertOk();

        // Duplicate connection replacement detection
        $this->actingAs($this->learner)
            ->postJson("/api/v1/matches/{$matchId}/heartbeat", ['connection_token' => 'tab-alpha'])
            ->assertOk()
            ->assertJsonPath('replaced_duplicate', false);

        $this->actingAs($this->learner)
            ->postJson("/api/v1/matches/{$matchId}/heartbeat", ['connection_token' => 'tab-beta'])
            ->assertOk()
            ->assertJsonPath('replaced_duplicate', true);

        // Rival disconnects -> broadcast OpponentDisconnected
        $this->actingAs($this->rival)
            ->postJson("/api/v1/matches/{$matchId}/disconnect")
            ->assertOk();

        Event::assertDispatched(OpponentDisconnected::class, fn ($e) => $e->userId === $this->rival->id);

        // Rival reconnects within grace period -> broadcast OpponentReconnected
        $this->actingAs($this->rival)
            ->postJson("/api/v1/matches/{$matchId}/heartbeat", ['connection_token' => 'rival-tab-1'])
            ->assertOk()
            ->assertJsonPath('reconnected', true);

        Event::assertDispatched(OpponentReconnected::class, fn ($e) => $e->userId === $this->rival->id);

        // Rival disconnects again and grace period expires (backdate disconnected_at)
        $this->actingAs($this->rival)->postJson("/api/v1/matches/{$matchId}/disconnect")->assertOk();
        MatchPlayer::where('game_match_id', $matchId)
            ->where('user_id', $this->rival->id)
            ->update(['disconnected_at' => now()->subSeconds(45)]);

        $afterGrace = $this->actingAs($this->learner)
            ->postJson("/api/v1/matches/{$matchId}/heartbeat", ['connection_token' => 'tab-beta'])
            ->assertOk();

        $this->assertSame('abandoned', $afterGrace->json('match.status'));
        $this->assertSame($this->learner->id, (int) $afterGrace->json('match.winner_user_id'));
        $this->assertSame($this->rival->id, (int) $afterGrace->json('match.abandoned_by_user_id'));

        Event::assertDispatched(MatchCompleted::class, fn ($e) => $e->status === 'abandoned' && $e->winnerUserId === $this->learner->id);
    }
}
