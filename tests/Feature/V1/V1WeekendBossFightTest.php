<?php

namespace Tests\Feature\V1;

use App\Models\AiGenerationLog;
use App\Models\AiSetting;
use App\Models\BossMessage;
use App\Models\BossScenario;
use App\Models\BossSession;
use App\Models\User;
use App\Models\XpTransaction;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class V1WeekendBossFightTest extends TestCase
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

    public function test_all_seven_scenarios_and_boss_character_metadata_are_served(): void
    {
        $res = $this->actingAs($this->learner)
            ->getJson('/api/v1/boss/scenarios')
            ->assertOk();

        $scenarios = collect($res->json('scenarios'));
        $this->assertCount(7, $scenarios);

        $expectedSlugs = ['airport', 'cafe', 'hotel', 'job_interview', 'shopping', 'directions', 'daily_life'];
        foreach ($expectedSlugs as $slug) {
            $item = $scenarios->firstWhere('slug', $slug);
            $this->assertNotNull($item, "Missing boss scenario '{$slug}'");
            $this->assertNotEmpty($item['boss_name']);
            $this->assertNotEmpty($item['personality']);
            $this->assertNotEmpty($item['conversation_style']);
            $this->assertNotEmpty($item['difficulty']);
            $this->assertNotEmpty($item['badge_title']);
            $this->assertGreaterThanOrEqual(180, $item['time_limit_seconds']);
            $this->assertCount(3, $item['objectives']);
        }
    }

    public function test_complete_scenario_persists_history_tracks_objectives_evaluates_5_criteria_and_awards_badge_idempotently(): void
    {
        $start = $this->actingAs($this->learner)
            ->postJson('/api/v1/boss/sessions', ['scenario_slug' => 'directions'])
            ->assertCreated();

        $sessionId = (int) $start->json('session.id');
        $this->assertSame('active', $start->json('session.status'));
        $this->assertCount(3, $start->json('session.objectives_progress'));
        $this->assertFalse($start->json('session.objectives_progress.0.completed'));

        // Rival cannot read or play learner's session
        $this->actingAs($this->rival)->getJson("/api/v1/boss/sessions/{$sessionId}")->assertForbidden();
        $this->actingAs($this->rival)
            ->postJson("/api/v1/boss/sessions/{$sessionId}/messages", ['message' => 'Excuse me?'])
            ->assertForbidden();

        // Turn 1
        $t1 = $this->actingAs($this->learner)
            ->postJson("/api/v1/boss/sessions/{$sessionId}/messages", [
                'message' => 'Hello Guide Oliver, could you please tell me how to get to the museum?',
            ])
            ->assertOk()
            ->assertJsonStructure([
                'source',
                'coach_tip',
                'mistake_explanation',
                'suggested_improvement',
                'boss_mood',
                'session',
            ]);
        $this->assertTrue($t1->json('session.objectives_progress.0.completed'));

        // Turn 2
        $this->actingAs($this->learner)
            ->postJson("/api/v1/boss/sessions/{$sessionId}/messages", [
                'message' => 'Could you name a clear landmark on the corner and tell me how long it takes to walk?',
            ])
            ->assertOk();

        // Turn 3 -> completes scenario
        $t3 = $this->actingAs($this->learner)
            ->postJson("/api/v1/boss/sessions/{$sessionId}/messages", [
                'message' => 'Got it, straight past the green fountain and left at Maple Street. Thank you so much!',
            ])
            ->assertOk();

        $this->assertSame('completed', $t3->json('session.status'));
        $this->assertSame(3, $t3->json('session.turn_count'));
        $this->assertGreaterThan(0, $t3->json('session.xp_earned'));

        // All 5 criteria present
        $rubric = $t3->json('session.rubric_scores');
        foreach (['grammar', 'vocabulary', 'relevance', 'clarity', 'task_completion'] as $criterion) {
            $this->assertArrayHasKey($criterion, $rubric);
            $this->assertGreaterThanOrEqual(50, $rubric[$criterion]);
        }

        // Badge + non-certification disclaimer
        $this->assertSame('compass_guide', $t3->json('session.badge_awarded.code'));
        $this->assertSame('Compass Guide', $t3->json('session.badge_awarded.title'));
        $this->assertStringContainsString(
            'not an official language proficiency certification',
            $t3->json('session.evaluation_summary.disclaimer')
        );

        // Conversation history persists in DB, show endpoint, and sessions list
        $this->assertSame(7, BossMessage::where('boss_session_id', $sessionId)->count());
        $historyList = $this->actingAs($this->learner)->getJson('/api/v1/boss/sessions')->assertOk();
        $this->assertSame($sessionId, (int) $historyList->json('sessions.0.id'));

        // Idempotent reward: extra complete call grants zero extra XP transactions
        $this->actingAs($this->learner)
            ->postJson("/api/v1/boss/sessions/{$sessionId}/complete")
            ->assertOk()
            ->assertJsonPath('session.status', 'completed');

        $this->assertSame(
            1,
            XpTransaction::where('user_id', $this->learner->id)
                ->where('source_type', 'boss_fight')
                ->where('source_id', $sessionId)
                ->count()
        );
    }

    public function test_configured_gemini_turn_and_safe_fallbacks_on_error_and_daily_quota_limit(): void
    {
        Config::set('services.gemini.api_key', 'secret-boss-key-456');

        $start = $this->actingAs($this->learner)
            ->postJson('/api/v1/boss/sessions', ['scenario_slug' => 'cafe'])
            ->assertCreated();
        $sessionId = (int) $start->json('session.id');

        // 1. Valid Gemini response followed by upstream 504 timeout
        Http::fakeSequence('generativelanguage.googleapis.com/*')
            ->push([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'boss_reply' => 'Coming right up! One large oat latte—would you like a warm croissant too?',
                                'coach_tip' => 'Great polite coffee-shop phrasing!',
                                'mistake_explanation' => 'Clear ordering phrase with polite modal "Could I".',
                                'suggested_improvement' => 'Could I also ask for extra foam on my oat latte, please?',
                                'boss_mood' => 'impressed',
                                'completed_objective_indices' => [0],
                                'grammar' => 91,
                                'vocabulary' => 88,
                                'relevance' => 94,
                                'clarity' => 92,
                                'task_completion' => 90,
                            ]),
                        ]],
                    ],
                ]],
                'usageMetadata' => ['totalTokenCount' => 120],
            ], 200)
            ->push(['error' => 'timeout'], 504)
            ->push(['error' => 'timeout'], 504)
            ->push(['error' => 'timeout'], 504);

        $r1 = $this->actingAs($this->learner)
            ->postJson("/api/v1/boss/sessions/{$sessionId}/messages", [
                'message' => 'Could I have a large iced latte with oat milk, please?',
            ])
            ->assertOk()
            ->assertJsonPath('source', 'gemini')
            ->assertJsonPath('boss_mood', 'impressed');
        $this->assertStringNotContainsString('secret-boss-key-456', $r1->getContent());

        // 2. Gemini upstream failure falls back gracefully without 500
        $r2 = $this->actingAs($this->learner)
            ->postJson("/api/v1/boss/sessions/{$sessionId}/messages", [
                'message' => 'What pastry do you recommend today?',
            ])
            ->assertOk()
            ->assertJsonPath('source', 'fallback');
        $this->assertNotEmpty($r2->json('session.transcript'));

        // 3. Daily AI quota reached triggers immediate safe fallback without calling Gemini
        AiSetting::first()?->update(['daily_generation_limit' => 2]);
        for ($i = 0; $i < 2; $i++) {
            AiGenerationLog::create([
                'user_id' => $this->learner->id,
                'provider' => 'gemini',
                'model' => 'gemini-2.0-flash',
                'feature' => 'roleplay_turn',
                'prompt_hash' => sha1("limit-{$i}"),
                'request_payload_json' => ['scenario' => 'cafe', 'turn' => $i + 1],
                'response_summary_json' => ['source' => 'gemini'],
                'status' => 'success',
                'latency_ms' => 100,
                'tokens_used' => 50,
            ]);
        }

        $r3 = $this->actingAs($this->learner)
            ->postJson("/api/v1/boss/sessions/{$sessionId}/messages", [
                'message' => 'Thank you! May I have my receipt, please?',
            ])
            ->assertOk()
            ->assertJsonPath('source', 'fallback_limit');
        $this->assertSame('completed', $r3->json('session.status'));
    }

    public function test_scenario_timer_timeout_and_early_completion(): void
    {
        $start = $this->actingAs($this->learner)
            ->postJson('/api/v1/boss/sessions', ['scenario_slug' => 'hotel'])
            ->assertCreated();
        $sessionId = (int) $start->json('session.id');

        // Cannot complete early with 0 turns unless timed_out=true
        $this->actingAs($this->learner)
            ->postJson("/api/v1/boss/sessions/{$sessionId}/complete", ['timed_out' => false])
            ->assertUnprocessable();

        // One turn then timed_out completion works cleanly
        $this->actingAs($this->learner)
            ->postJson("/api/v1/boss/sessions/{$sessionId}/messages", [
                'message' => 'Hello, I have a reservation under Alex Rivera for three nights.',
            ])
            ->assertOk();

        // Simulate expired clock
        BossSession::where('id', $sessionId)->update(['expires_at' => now()->subSeconds(5)]);

        $expiredTurn = $this->actingAs($this->learner)
            ->postJson("/api/v1/boss/sessions/{$sessionId}/messages", [
                'message' => 'Could I have a quiet room?',
            ])
            ->assertOk()
            ->assertJsonPath('source', 'timeout');

        $this->assertSame('completed', $expiredTurn->json('session.status'));
        $this->assertTrue((bool) $expiredTurn->json('session.timed_out'));
        $this->assertGreaterThan(0, $expiredTurn->json('session.xp_earned'));
    }
}
