<?php

namespace Tests\Feature\V1;

use App\Models\LearningCategory;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class V1ApiValidationAndResourcesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_form_requests_reject_invalid_payloads_with_422(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'A',
            'email' => 'not-an-email',
            'password' => 'short',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);

        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();

        $this->actingAs($learner)
            ->postJson('/api/v1/learning/sessions', [
                'mode' => 'unknown_mode',
                'count' => 99,
            ])->assertStatus(422)
            ->assertJsonValidationErrors(['mode', 'count']);

        $this->actingAs($learner)
            ->postJson('/api/v1/matches', [
                'opponent' => 'invalid-opponent',
            ])->assertStatus(422)
            ->assertJsonValidationErrors(['opponent']);
    }

    public function test_question_resources_never_leak_correct_answers_or_explanations_to_learners(): void
    {
        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();

        $res = $this->actingAs($learner)
            ->getJson('/api/v1/questions?mode=multiple_choice&limit=5')
            ->assertOk()
            ->assertJsonStructure([
                'questions' => [
                    '*' => ['id', 'mode', 'difficulty', 'prompt', 'options', 'tags'],
                ],
            ]);

        $firstQuestion = $res->json('questions.0');
        $this->assertArrayNotHasKey('correct_answer_json', $firstQuestion);
        $this->assertArrayNotHasKey('explanation', $firstQuestion);

        if (is_array($firstQuestion['options'] ?? null) && isset($firstQuestion['options'][0]) && is_array($firstQuestion['options'][0])) {
            $this->assertArrayNotHasKey('is_correct', $firstQuestion['options'][0]);
        }
    }

    public function test_versioned_learning_leaderboard_achievements_and_boss_resources(): void
    {
        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();
        $catSlug = LearningCategory::value('slug');

        $this->actingAs($learner)
            ->getJson('/api/v1/learning/categories')
            ->assertOk()
            ->assertJsonStructure(['categories' => ['*' => ['id', 'slug', 'name', 'lessons']]]);

        $this->actingAs($learner)
            ->getJson("/api/v1/learning/lessons?category={$catSlug}")
            ->assertOk()
            ->assertJsonStructure(['lessons' => ['*' => ['id', 'slug', 'title', 'difficulty', 'xp_reward']]]);

        $this->actingAs($learner)
            ->getJson('/api/v1/leaderboards')
            ->assertOk()
            ->assertJsonStructure(['season', 'entries']);

        $this->actingAs($learner)
            ->getJson('/api/v1/achievements')
            ->assertOk()
            ->assertJsonStructure(['achievements' => ['*' => ['id', 'code', 'title', 'unlocked']]]);

        $scenarios = $this->actingAs($learner)
            ->getJson('/api/v1/boss/scenarios')
            ->assertOk()
            ->assertJsonStructure(['scenarios' => ['*' => ['id', 'slug', 'title', 'boss_name']]]);

        $slug = $scenarios->json('scenarios.0.slug');
        $start = $this->actingAs($learner)
            ->postJson('/api/v1/boss/sessions', ['scenario_slug' => $slug])
            ->assertCreated();

        $sessionId = $start->json('session.id');
        $this->actingAs($learner)
            ->postJson("/api/v1/boss/sessions/{$sessionId}/messages", [
                'message' => 'Hello Captain Clara, could I please check in my luggage?',
            ])
            ->assertOk()
            ->assertJsonStructure(['coach_tip', 'session' => ['messages']]);
    }
}
