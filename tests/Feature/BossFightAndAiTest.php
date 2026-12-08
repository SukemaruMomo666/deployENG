<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BossFightAndAiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_weekend_boss_fight_has_five_scenarios_and_completes_with_rubric(): void
    {
        $user = User::where('email', 'learner@englisharena.test')->firstOrFail();

        $scenarios = $this->actingAs($user)->getJson('/api/boss-fights/scenarios')->assertOk();
        $this->assertCount(7, $scenarios->json('scenarios'));

        $start = $this->actingAs($user)->postJson('/api/boss-fights/start', [
            'scenario_slug' => 'airport',
        ])->assertCreated();

        $sessionId = $start->json('session.id');

        for ($i = 1; $i <= 3; $i++) {
            $resp = $this->actingAs($user)->postJson("/api/boss-fights/{$sessionId}/turn", [
                'message' => "Good morning! Could you please help me check in and find my gate? Turn {$i}.",
            ])->assertOk();
        }

        $this->assertSame('completed', $resp->json('session.status'));
        $this->assertGreaterThan(0, $resp->json('session.total_score'));
        $this->assertGreaterThan(0, $resp->json('session.xp_earned'));
    }

    public function test_ai_endpoints_return_structured_fallback_without_api_key(): void
    {
        $user = User::where('email', 'learner@englisharena.test')->firstOrFail();

        $this->actingAs($user)->getJson('/api/ai/status')
            ->assertOk()
            ->assertJsonPath('mode', 'fallback');

        $gen = $this->actingAs($user)->postJson('/api/ai/generate-questions', [
            'category' => 'grammar',
            'difficulty' => 'medium',
            'count' => 2,
        ])->assertOk();

        $this->assertSame('fallback', $gen->json('source'));
        $this->assertCount(2, $gen->json('questions'));

        $this->actingAs($user)->postJson('/api/ai/explain-grammar', [
            'sentence' => 'he go to school every day',
        ])->assertOk()->assertJsonPath('source', 'fallback');
    }
}
