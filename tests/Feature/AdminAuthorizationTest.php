<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_learner_cannot_access_admin_endpoints(): void
    {
        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();

        $this->actingAs($learner)->getJson('/api/admin/overview')->assertForbidden();
        $this->actingAs($learner)->getJson('/api/admin/users')->assertForbidden();
    }

    public function test_admin_can_manage_questions_and_ai_settings(): void
    {
        $admin = User::where('email', 'admin@englisharena.test')->firstOrFail();
        $catId = Category::firstOrFail()->id;

        $this->actingAs($admin)->getJson('/api/admin/overview')->assertOk();

        $created = $this->actingAs($admin)->postJson('/api/admin/questions', [
            'category_id' => $catId,
            'mode' => 'multiple_choice',
            'difficulty' => 'easy',
            'prompt' => 'Admin added test question?',
            'options_json' => ['Yes', 'No', 'Maybe', 'Later'],
            'correct_answer_json' => ['index' => 0, 'value' => 'Yes'],
            'explanation' => 'Clear sample explanation.',
        ])->assertCreated();

        $qId = $created->json('question.id');

        $this->actingAs($admin)->patchJson('/api/admin/ai-settings', [
            'temperature' => 0.35,
        ])->assertOk()->assertJsonPath('settings.temperature', 0.35);

        $this->actingAs($admin)->deleteJson("/api/admin/questions/{$qId}")->assertOk();
    }
}
