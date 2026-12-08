<?php

namespace Tests\Feature\V1;

use App\Models\BossScenario;
use App\Models\BossSession;
use App\Models\LearningSession;
use App\Models\Quest;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\UserQuest;
use App\Services\GameMatchV1Service;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class V1SecurityAndAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $learner;
    private User $rival;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->learner = User::where('email', 'learner@englisharena.test')->firstOrFail();
        $this->rival = User::where('email', 'rival@englisharena.test')->firstOrFail();
        $this->admin = User::where('email', 'admin@englisharena.test')->firstOrFail();
    }

    public function test_security_headers_are_attached_to_responses(): void
    {
        $response = $this->getJson('/api/health')->assertOk();

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString('camera=()', (string) $response->headers->get('Permissions-Policy'));
    }

    public function test_sql_injection_payloads_do_not_bypass_auth_or_leak_records(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => "' OR 1=1 --",
            'password' => "' OR '1'='1",
        ])->assertStatus(422);

        $adminUsers = $this->actingAs($this->admin)
            ->getJson("/api/v1/admin/users?search=' OR 1=1 --")
            ->assertOk();
        $this->assertCount(0, $adminUsers->json('users'));

        $this->actingAs($this->learner)
            ->getJson("/api/v1/questions?search='; DROP TABLE users; --")
            ->assertOk();
    }

    public function test_csv_export_neutralizes_formula_injection(): void
    {
        User::factory()->create([
            'name' => '=HYPERLINK("http://evil.example","ClickMe")',
            'email' => 'formula@englisharena.test',
        ]);

        $response = $this->actingAs($this->admin)
            ->get('/api/v1/admin/analytics/export?type=users')
            ->assertOk();

        $body = $response->getContent();
        $this->assertStringContainsString("'=HYPERLINK", $body);
    }

    public function test_avatar_upload_enforces_strict_image_mimes_and_allows_valid_png(): void
    {
        Storage::fake('public');

        // Reject SVG upload (potential stored XSS vector if served inline)
        $svg = UploadedFile::fake()->create('evil.svg', 10, 'image/svg+xml');
        $this->actingAs($this->learner)
            ->post('/api/v1/users/me/avatar', ['avatar' => $svg], ['Accept' => 'application/json'])
            ->assertStatus(422);

        // Reject spoofed PHP upload
        $php = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');
        $this->actingAs($this->learner)
            ->post('/api/v1/users/me/avatar', ['avatar' => $php], ['Accept' => 'application/json'])
            ->assertStatus(422);

        // Allow safe PNG image
        $png = UploadedFile::fake()->image('arlo.png', 256, 256);
        $this->actingAs($this->learner)
            ->post('/api/v1/users/me/avatar', ['avatar' => $png], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonStructure(['avatar_url', 'user']);
    }

    public function test_idor_access_is_blocked_across_user_learning_boss_match_notifications_quests_and_ai_jobs(): void
    {
        $thirdUser = User::factory()->create(['email' => 'third@englisharena.test']);

        // User profile / stats / history IDOR
        $this->actingAs($this->rival)->getJson("/api/v1/users/{$this->learner->id}/profile")->assertForbidden();
        $this->actingAs($this->rival)->patchJson("/api/v1/users/{$this->learner->id}/profile", ['name' => 'Hacked'])->assertForbidden();
        $this->actingAs($this->rival)->getJson("/api/v1/users/{$this->learner->id}/statistics")->assertForbidden();
        $this->actingAs($this->rival)->getJson("/api/v1/users/{$this->learner->id}/history")->assertForbidden();

        // Learning session IDOR
        $sessionStart = $this->actingAs($this->learner)
            ->postJson('/api/v1/learning/sessions', ['mode' => 'multiple_choice', 'count' => 1])
            ->assertCreated();
        $sessionId = $sessionStart->json('session.id');
        $questionId = $sessionStart->json('questions.0.id');

        $this->actingAs($this->rival)
            ->postJson("/api/v1/learning/sessions/{$sessionId}/attempts", [
                'question_id' => $questionId,
                'answer' => 0,
            ])
            ->assertForbidden();
        $this->actingAs($this->rival)
            ->postJson("/api/v1/learning/sessions/{$sessionId}/complete")
            ->assertForbidden();

        // Boss session IDOR
        $scenario = BossScenario::firstOrFail();
        $bossRes = $this->actingAs($this->learner)
            ->postJson('/api/v1/boss/sessions', ['scenario_slug' => $scenario->slug])
            ->assertCreated();
        $bossSessionId = $bossRes->json('session.id');

        $this->actingAs($this->rival)->getJson("/api/v1/boss/sessions/{$bossSessionId}")->assertForbidden();
        $this->actingAs($this->rival)->postJson("/api/v1/boss/sessions/{$bossSessionId}/messages", ['message' => 'Hello!'])->assertForbidden();
        $this->actingAs($this->rival)->postJson("/api/v1/boss/sessions/{$bossSessionId}/complete")->assertForbidden();

        // Match IDOR
        $matchService = app(GameMatchV1Service::class);
        $match = $matchService->createMatch($this->learner, 'ai', 'grammar_correction', 2);
        $this->actingAs($thirdUser)->getJson("/api/v1/matches/{$match->id}")->assertForbidden();

        // Notification IDOR
        $notif = UserNotification::create([
            'user_id' => $this->learner->id,
            'type' => 'system',
            'title' => 'Private Note',
            'message' => 'Private details',
        ]);
        $this->actingAs($this->rival)->postJson("/api/v1/users/me/notifications/{$notif->id}/read")->assertForbidden();

        // Quest claim IDOR
        $quest = Quest::firstOrFail();
        $userQuest = UserQuest::create([
            'user_id' => $this->learner->id,
            'quest_id' => $quest->id,
            'quest_date' => now()->toDateString(),
            'progress' => $quest->target_count,
            'completed' => true,
        ]);
        $this->actingAs($this->rival)->postJson("/api/v1/quests/{$userQuest->id}/claim")->assertForbidden();

        // AI async job IDOR
        Cache::put('ai_job:test-job-1', [
            'job_id' => 'test-job-1',
            'user_id' => $this->learner->id,
            'status' => 'completed',
        ], 300);
        $this->actingAs($this->rival)->getJson('/api/v1/ai/jobs/test-job-1')->assertForbidden();
    }

    public function test_websocket_private_channel_authorization_rejects_non_participants(): void
    {
        $thirdUser = User::factory()->create(['email' => 'outsider@englisharena.test']);
        $match = app(GameMatchV1Service::class)->createMatch($this->learner, 'ai', 'multiple_choice', 2);

        Config::set('broadcasting.default', 'reverb');
        Config::set('broadcasting.connections.reverb.key', 'test-key');
        Config::set('broadcasting.connections.reverb.secret', 'test-secret');
        Config::set('broadcasting.connections.reverb.app_id', 'english-arena');
        app(\Illuminate\Broadcasting\BroadcastManager::class)->forgetDrivers();
        require base_path('routes/channels.php');

        // User channel: outsider blocked, owner allowed
        $this->actingAs($thirdUser)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '1234.5678',
                'channel_name' => "private-arena.user.{$this->learner->id}",
            ])
            ->assertForbidden();

        $this->actingAs($this->learner)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '1234.5678',
                'channel_name' => "private-arena.user.{$this->learner->id}",
            ])
            ->assertOk();

        // Match channel: outsider blocked, participant allowed
        $this->actingAs($thirdUser)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '1234.5678',
                'channel_name' => "private-game.match.{$match->id}",
            ])
            ->assertForbidden();

        $this->actingAs($this->learner)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '1234.5678',
                'channel_name' => "private-game.match.{$match->id}",
            ])
            ->assertOk();
    }

    public function test_duplicate_reward_submissions_and_completed_match_tampering_are_blocked(): void
    {
        // Legacy quest claim cannot be claimed twice
        $quest = Quest::firstOrFail();
        $userQuest = UserQuest::create([
            'user_id' => $this->learner->id,
            'quest_id' => $quest->id,
            'quest_date' => now()->toDateString(),
            'progress' => $quest->target_count,
            'completed' => true,
        ]);

        $xpBefore = $this->learner->xp;
        $this->actingAs($this->learner)->postJson("/api/quests/{$userQuest->id}/claim")->assertOk();
        $this->actingAs($this->learner)->postJson("/api/quests/{$userQuest->id}/claim")->assertStatus(422);
        $this->assertSame($xpBefore + $quest->xp_reward, $this->learner->fresh()->xp);

        // Legacy learning session complete cannot award XP twice
        $start = $this->actingAs($this->learner)
            ->postJson('/api/learn/sessions', ['mode' => 'multiple_choice', 'count' => 1])
            ->assertCreated();
        $sessionId = $start->json('session.id');

        $firstComplete = $this->actingAs($this->learner)
            ->postJson("/api/learn/sessions/{$sessionId}/complete")
            ->assertOk();
        $xpAfterFirst = $this->learner->fresh()->xp;
        $this->assertGreaterThan($xpBefore, $xpAfterFirst);

        $secondComplete = $this->actingAs($this->learner)
            ->postJson("/api/learn/sessions/{$sessionId}/complete")
            ->assertOk();
        $this->assertNull($secondComplete->json('progression'));
        $this->assertSame($xpAfterFirst, $this->learner->fresh()->xp);

        // Completed match rejects answer tampering
        $matchService = app(GameMatchV1Service::class);
        $match = $matchService->createMatch($this->learner, 'ai', 'multiple_choice', 1);
        $matchService->startMatch($match, $this->learner);
        $matchService->completeMatch($match->fresh(), 'completed');

        $this->actingAs($this->learner)
            ->postJson("/api/v1/matches/{$match->id}/answers", [
                'round_number' => 1,
                'answer' => 0,
            ])
            ->assertStatus(422);
    }

    public function test_secrets_are_never_exposed_in_public_or_admin_endpoints(): void
    {
        Config::set('services.gemini.api_key', 'SECRET_GEMINI_XYZ_987');
        Config::set('services.google.client_secret', 'SECRET_GOOGLE_XYZ_654');
        Config::set('reverb.apps.apps.0.secret', 'SECRET_REVERB_XYZ_321');

        $responses = [
            $this->getJson('/api/health')->getContent(),
            $this->getJson('/api/v1/auth/oauth-status')->getContent(),
            $this->actingAs($this->learner)->getJson('/api/v1/ai/status')->getContent(),
            $this->actingAs($this->admin)->getJson('/api/v1/admin/ai-settings')->getContent(),
        ];

        foreach ($responses as $payload) {
            $this->assertStringNotContainsString('SECRET_GEMINI_XYZ_987', $payload);
            $this->assertStringNotContainsString('SECRET_GOOGLE_XYZ_654', $payload);
            $this->assertStringNotContainsString('SECRET_REVERB_XYZ_321', $payload);
        }
    }

    public function test_core_endpoints_execute_with_bounded_database_queries(): void
    {
        DB::enableQueryLog();

        DB::flushQueryLog();
        $this->actingAs($this->learner)->getJson('/api/v1/learning/modes')->assertOk();
        $learningQueries = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->actingAs($this->learner)->getJson('/api/v1/leaderboards')->assertOk();
        $leaderboardQueries = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->actingAs($this->admin)->getJson('/api/v1/admin/overview')->assertOk();
        $adminOverviewQueries = count(DB::getQueryLog());

        DB::disableQueryLog();

        $this->assertLessThanOrEqual(20, $learningQueries);
        $this->assertLessThanOrEqual(25, $leaderboardQueries);
        $this->assertLessThanOrEqual(30, $adminOverviewQueries);
    }
}
