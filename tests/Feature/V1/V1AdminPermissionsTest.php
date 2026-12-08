<?php

namespace Tests\Feature\V1;

use App\Models\GameRule;
use App\Models\LearningCategory;
use App\Models\Question;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class V1AdminPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_non_admin_and_banned_admin_cannot_access_v1_admin_endpoints(): void
    {
        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();

        $this->actingAs($learner)->getJson('/api/v1/admin/overview')->assertForbidden();
        $this->actingAs($learner)->postJson('/api/v1/admin/categories', ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($learner)->getJson('/api/v1/admin/ai-logs')->assertForbidden();

        $admin = User::where('email', 'admin@englisharena.test')->firstOrFail();
        $admin->update(['is_banned' => true]);

        $this->actingAs($admin)->getJson('/api/v1/admin/overview')->assertForbidden();
    }

    public function test_admin_can_manage_categories_lessons_questions_rules_and_users(): void
    {
        $admin = User::where('email', 'admin@englisharena.test')->firstOrFail();
        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();

        $catRes = $this->actingAs($admin)
            ->postJson('/api/v1/admin/categories', [
                'name' => 'Phrasal Verbs',
                'description' => 'Everyday phrasal verbs',
                'color_hex' => '#38BDF8',
            ])->assertCreated()
            ->assertJsonPath('category.slug', 'phrasal-verbs');

        $catId = $catRes->json('category.id');

        $lessonRes = $this->actingAs($admin)
            ->postJson('/api/v1/admin/lessons', [
                'learning_category_id' => $catId,
                'title' => 'Phrasal Verbs 101',
                'difficulty' => 'easy',
                'xp_reward' => 60,
            ])->assertCreated()
            ->assertJsonPath('lesson.learning_category_id', $catId);

        $lessonId = $lessonRes->json('lesson.id');

        $qRes = $this->actingAs($admin)
            ->postJson('/api/v1/admin/questions', [
                'learning_category_id' => $catId,
                'learning_lesson_id' => $lessonId,
                'mode' => 'multiple_choice',
                'difficulty' => 'easy',
                'prompt' => 'Which phrasal verb means "cancel"?',
                'explanation' => '"Call off" means to cancel an event.',
                'options' => [
                    ['label' => 'Call off', 'is_correct' => true],
                    ['label' => 'Call in', 'is_correct' => false],
                    ['label' => 'Look after', 'is_correct' => false],
                    ['label' => 'Turn up', 'is_correct' => false],
                ],
                'tags' => ['phrasal', 'easy'],
            ])->assertCreated();

        $questionId = $qRes->json('question.id');
        $this->assertDatabaseHas('question_options', ['question_id' => $questionId, 'label' => 'Call off', 'is_correct' => true]);
        $this->assertDatabaseHas('question_tags', ['question_id' => $questionId, 'tag' => 'phrasal']);

        // Soft delete works cleanly
        $this->actingAs($admin)
            ->deleteJson("/api/v1/admin/questions/{$questionId}")
            ->assertOk();
        $this->assertSoftDeleted('questions', ['id' => $questionId]);

        $rule = GameRule::firstOrFail();
        $this->actingAs($admin)
            ->patchJson("/api/v1/admin/rules/{$rule->id}", ['value' => '95'])
            ->assertOk();

        // Admin cannot ban themselves
        $this->actingAs($admin)
            ->patchJson("/api/v1/admin/users/{$admin->id}", ['is_banned' => true])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->patchJson("/api/v1/admin/users/{$learner->id}", ['is_banned' => true])
            ->assertOk()
            ->assertJsonPath('user.is_banned', true);

        $this->actingAs($admin)
            ->getJson('/api/v1/admin/ai-logs')
            ->assertOk()
            ->assertJsonStructure(['logs']);
    }
}
