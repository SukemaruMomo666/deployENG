<?php

namespace Tests\Feature\V1;

use App\Models\DailyStreak;
use App\Models\OauthAccount;
use App\Models\Quest;
use App\Models\User;
use App\Models\UserQuest;
use App\Models\XpTransaction;
use App\Services\GameMatchV1Service;
use App\Services\XpLedgerService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class V1DatabaseConstraintsAndIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_unique_and_foreign_key_constraints_are_enforced(): void
    {
        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();

        OauthAccount::create([
            'user_id' => $learner->id,
            'provider' => 'google',
            'provider_user_id' => 'dup-google-id',
        ]);

        $this->expectException(QueryException::class);
        OauthAccount::create([
            'user_id' => $learner->id,
            'provider' => 'google',
            'provider_user_id' => 'dup-google-id',
        ]);
    }

    public function test_daily_streak_and_xp_transaction_idempotency_constraints(): void
    {
        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();
        $startingXp = $learner->xp;

        $ledger = app(XpLedgerService::class);
        $first = $ledger->grant($learner, 'tx:test:unique-1', 50, 'test', 1, 'First award', 10);
        $second = $ledger->grant($learner, 'tx:test:unique-1', 50, 'test', 1, 'Duplicate attempt', 10);

        $this->assertFalse($first['duplicate']);
        $this->assertTrue($second['duplicate']);
        $this->assertEquals($startingXp + 50, $learner->fresh()->xp);
        $this->assertEquals(1, XpTransaction::where('idempotency_key', 'tx:test:unique-1')->count());

        $this->expectException(QueryException::class);
        DailyStreak::create([
            'user_id' => $learner->id,
            'activity_date' => now()->toDateString(),
            'xp_earned' => 10,
            'sessions_completed' => 1,
            'streak_count' => 1,
        ]);
    }

    public function test_learning_session_complete_ignores_client_xp_and_is_idempotent(): void
    {
        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();
        $beforeXp = $learner->xp;

        $start = $this->actingAs($learner)
            ->postJson('/api/v1/learning/sessions', [
                'mode' => 'multiple_choice',
                'count' => 2,
            ])->assertCreated();

        $sessionId = $start->json('session.id');
        $firstQuestionId = $start->json('questions.0.id');

        $this->actingAs($learner)
            ->postJson("/api/v1/learning/sessions/{$sessionId}/attempts", [
                'question_id' => $firstQuestionId,
                'answer' => 0,
                'response_time_ms' => 3000,
                'is_correct' => true, // spoofed
                'points_awarded' => 9999, // spoofed
            ])->assertOk();

        // Client sends spoofed xp_earned / score, backend computes from DB
        $complete1 = $this->actingAs($learner)
            ->postJson("/api/v1/learning/sessions/{$sessionId}/complete", [
                'xp_earned' => 999999,
                'score' => 999999,
            ])->assertOk();

        $awarded = $complete1->json('xp_awarded');
        $this->assertGreaterThan(0, $awarded);
        $this->assertLessThan(200, $awarded);
        $this->assertEquals($beforeXp + $awarded, $learner->fresh()->xp);

        // Repeat completion must not double award XP
        $complete2 = $this->actingAs($learner)
            ->postJson("/api/v1/learning/sessions/{$sessionId}/complete")
            ->assertOk();

        $this->assertTrue($complete2->json('duplicate'));
        $this->assertEquals(0, $complete2->json('xp_awarded'));
        $this->assertEquals($beforeXp + $awarded, $learner->fresh()->xp);
    }

    public function test_game_match_completion_and_quest_claim_are_atomic_and_idempotent(): void
    {
        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();
        $beforeXp = $learner->xp;

        $matchService = app(GameMatchV1Service::class);
        $match = $matchService->createMatch($learner, 'multiple_choice', true);

        $this->actingAs($learner)
            ->postJson("/api/v1/matches/{$match->id}/complete")
            ->assertOk();

        $xpAfterFirstComplete = $learner->fresh()->xp;
        $this->assertGreaterThan($beforeXp, $xpAfterFirstComplete);

        // Second complete call must not double-reward XP
        $this->actingAs($learner)
            ->postJson("/api/v1/matches/{$match->id}/complete")
            ->assertOk();

        $this->assertEquals($xpAfterFirstComplete, $learner->fresh()->xp);

        // Quest claim idempotency
        $quest = Quest::firstOrFail();
        $uq = UserQuest::updateOrCreate(
            [
                'user_id' => $learner->id,
                'quest_id' => $quest->id,
                'quest_date' => now()->toDateString(),
            ],
            [
                'progress' => $quest->target_count,
                'completed' => true,
                'claimed_at' => null,
            ]
        );

        $claim1 = $this->actingAs($learner)
            ->postJson("/api/v1/quests/{$uq->id}/claim")
            ->assertOk();
        $this->assertFalse($claim1->json('duplicate'));
        $xpAfterClaim = $learner->fresh()->xp;
        $this->assertEquals($xpAfterFirstComplete + $quest->xp_reward, $xpAfterClaim);

        $claim2 = $this->actingAs($learner)
            ->postJson("/api/v1/quests/{$uq->id}/claim")
            ->assertOk();
        $this->assertTrue($claim2->json('duplicate'));
        $this->assertEquals($xpAfterClaim, $learner->fresh()->xp);
    }
}
