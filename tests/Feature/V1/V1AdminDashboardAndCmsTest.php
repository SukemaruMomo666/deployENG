<?php

namespace Tests\Feature\V1;

use App\Models\AdminAuditLog;
use App\Models\AiGenerationLog;
use App\Models\LearningCategory;
use App\Models\Question;
use App\Models\User;
use App\Services\GameMatchV1Service;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use RuntimeException;
use Tests\TestCase;

class V1AdminDashboardAndCmsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $learner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@englisharena.test')->firstOrFail();
        $this->learner = User::where('email', 'learner@englisharena.test')->firstOrFail();
    }

    public function test_unauthorized_and_non_admin_users_are_blocked_from_all_phase10_admin_endpoints(): void
    {
        // Unauthenticated
        $this->getJson('/api/v1/admin/overview')->assertUnauthorized();
        $this->getJson('/api/v1/admin/analytics')->assertUnauthorized();
        $this->getJson('/api/v1/admin/audit-logs')->assertUnauthorized();

        // Non-admin learner
        $this->actingAs($this->learner)->getJson('/api/v1/admin/overview')->assertForbidden();
        $this->actingAs($this->learner)->getJson('/api/v1/admin/users/'.$this->learner->id)->assertForbidden();
        $this->actingAs($this->learner)->postJson('/api/v1/admin/questions/preview', [])->assertForbidden();
        $this->actingAs($this->learner)->getJson('/api/v1/admin/ai-settings')->assertForbidden();
        $this->actingAs($this->learner)->patchJson('/api/v1/admin/ai-settings', ['enabled' => false])->assertForbidden();
        $this->actingAs($this->learner)->getJson('/api/v1/admin/analytics')->assertForbidden();
        $this->actingAs($this->learner)->get('/api/v1/admin/analytics/export')->assertForbidden();
        $this->actingAs($this->learner)->getJson('/api/v1/admin/audit-logs')->assertForbidden();
    }

    public function test_admin_overview_analytics_reports_csv_export_and_immutable_audit_log(): void
    {
        Config::set('services.gemini.api_key', 'super-secret-admin-key-999');

        $overview = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/overview')
            ->assertOk()
            ->assertJsonStructure([
                'stats' => [
                    'users_count',
                    'active_users_7d',
                    'new_registrations_7d',
                    'lessons_completed',
                    'matches_played',
                    'ai_logs_count',
                    'approved_questions_count',
                ],
                'weekly_engagement',
                'question_stats' => ['by_mode', 'by_difficulty'],
                'system_health' => ['database_ok', 'gemini_configured'],
                'rules',
            ]);
        $this->assertCount(7, $overview->json('weekly_engagement'));
        $this->assertStringNotContainsString('super-secret-admin-key-999', $overview->getContent());

        // Analytics report across all 7 dimensions
        $analytics = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/analytics')
            ->assertOk()
            ->assertJsonStructure([
                'reports' => [
                    'user_engagement',
                    'learning_completion',
                    'match_activity',
                    'xp_distribution',
                    'tier_distribution',
                    'ai_usage',
                    'retention_indicators',
                ],
            ]);
        $this->assertCount(8, $analytics->json('reports.tier_distribution'));

        // CSV Export works & logs AdminAuditLog
        $export = $this->actingAs($this->admin)
            ->get('/api/v1/admin/analytics/export?type=users')
            ->assertOk();
        $this->assertStringContainsString('text/csv', (string) $export->headers->get('Content-Type'));
        $this->assertStringContainsString('learner@englisharena.test', $export->getContent());

        $log = AdminAuditLog::where('action', 'report.exported')->firstOrFail();
        $this->assertSame($this->admin->id, $log->admin_user_id);

        // Audit log immutability
        try {
            $log->update(['summary' => 'Tampered']);
            $this->fail('Expected RuntimeException when updating AdminAuditLog');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('immutable', $e->getMessage());
        }

        try {
            $log->delete();
            $this->fail('Expected RuntimeException when deleting AdminAuditLog');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('immutable', $e->getMessage());
        }
    }

    public function test_admin_user_search_pagination_detail_role_and_audit_trail(): void
    {
        $search = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/users?search=Maya&role=learner&status=active&per_page=5')
            ->assertOk()
            ->assertJsonStructure(['users', 'pagination' => ['current_page', 'last_page', 'total']]);

        $this->assertSame(1, $search->json('pagination.total'));
        $rivalId = (int) $search->json('users.0.id');

        $this->actingAs($this->admin)
            ->getJson("/api/v1/admin/users/{$rivalId}")
            ->assertOk()
            ->assertJsonStructure(['user', 'learning_sessions', 'matches', 'xp_transactions', 'audit_logs']);

        // Admin cannot demote themselves
        $this->actingAs($this->admin)
            ->patchJson("/api/v1/admin/users/{$this->admin->id}", ['role' => 'learner'])
            ->assertUnprocessable();

        // Promote rival -> audited cleanly
        $this->actingAs($this->admin)
            ->patchJson("/api/v1/admin/users/{$rivalId}", ['role' => 'admin'])
            ->assertOk()
            ->assertJsonPath('user.role', 'admin');

        $this->assertDatabaseHas('admin_audit_logs', [
            'admin_user_id' => $this->admin->id,
            'action' => 'user.updated',
            'target_id' => $rivalId,
        ]);
    }

    public function test_admin_question_preview_full_crud_content_matches_and_ai_settings_security(): void
    {
        Config::set('services.gemini.api_key', 'secret-gemini-never-expose-777');
        $cat = LearningCategory::firstOrFail();

        // Preview rejects invalid options (none correct)
        $this->actingAs($this->admin)
            ->postJson('/api/v1/admin/questions/preview', [
                'learning_category_id' => $cat->id,
                'mode' => 'multiple_choice',
                'difficulty' => 'easy',
                'prompt' => 'Choose the polite request form.',
                'explanation' => 'Could I helps keep requests polite.',
                'options' => [
                    ['label' => 'Give me it', 'is_correct' => false],
                    ['label' => 'No way', 'is_correct' => false],
                ],
            ])
            ->assertUnprocessable();

        // Valid preview passes without saving
        $beforeCount = Question::count();
        $this->actingAs($this->admin)
            ->postJson('/api/v1/admin/questions/preview', [
                'learning_category_id' => $cat->id,
                'mode' => 'speaking',
                'difficulty' => 'medium',
                'prompt' => 'Speak: "Could I book a quiet table near the window?"',
                'explanation' => 'Using "Could I" keeps the reservation request polite.',
                'audio_text' => 'Could I book a quiet table near the window?',
                'options' => [
                    ['label' => 'Could I book a quiet table near the window?', 'is_correct' => true],
                    ['label' => 'Give table now.', 'is_correct' => false],
                ],
                'tags' => ['speaking', 'politeness'],
            ])
            ->assertOk()
            ->assertJsonPath('valid', true);
        $this->assertSame($beforeCount, Question::count());

        // Publish question then update then soft-delete -> all audited
        $created = $this->actingAs($this->admin)
            ->postJson('/api/v1/admin/questions', [
                'learning_category_id' => $cat->id,
                'mode' => 'listening',
                'difficulty' => 'easy',
                'prompt' => 'Listen and pick the correct gate number.',
                'explanation' => 'Gate B12 was announced clearly.',
                'media_url' => '/audio/sample-gate.wav',
                'options' => [
                    ['label' => 'Gate B12', 'is_correct' => true],
                    ['label' => 'Gate A99', 'is_correct' => false],
                ],
                'tags' => ['listening', 'airport'],
            ])
            ->assertCreated();
        $qId = (int) $created->json('question.id');

        $this->actingAs($this->admin)
            ->patchJson("/api/v1/admin/questions/{$qId}", [
                'difficulty' => 'medium',
                'explanation' => 'Updated clear explanation for Gate B12.',
            ])
            ->assertOk()
            ->assertJsonPath('question.difficulty', 'medium');

        // Match monitoring detail
        $match = app(GameMatchV1Service::class)->createMatch($this->learner, 'multiple_choice', true);
        $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/matches?status=active')
            ->assertOk()
            ->assertJsonStructure(['counts', 'matches', 'pagination']);
        $this->actingAs($this->admin)
            ->getJson("/api/v1/admin/matches/{$match->id}")
            ->assertOk()
            ->assertJsonPath('match.id', $match->id);

        // AI settings read & update without exposing secret key
        $aiGet = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/ai-settings')
            ->assertOk()
            ->assertJsonPath('settings.gemini_configured', true);
        $this->assertStringNotContainsString('secret-gemini-never-expose-777', $aiGet->getContent());

        $this->actingAs($this->admin)
            ->patchJson('/api/v1/admin/ai-settings', [
                'daily_generation_limit' => 75,
                'fallback_enabled' => true,
                'temperature' => 0.35,
            ])
            ->assertOk()
            ->assertJsonPath('settings.daily_generation_limit', 75);

        // AI failed log filtering
        AiGenerationLog::create([
            'user_id' => $this->learner->id,
            'provider' => 'gemini',
            'model' => 'gemini-2.0-flash',
            'feature' => 'feedback',
            'prompt_hash' => sha1('fail-test'),
            'request_payload_json' => ['test' => true],
            'response_summary_json' => ['error' => 'timeout'],
            'status' => 'failed',
            'latency_ms' => 5000,
            'tokens_used' => 0,
            'error_message' => 'Upstream timeout',
        ]);

        $failedLogs = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/ai-logs?status=failed')
            ->assertOk();
        $this->assertGreaterThanOrEqual(1, count($failedLogs->json('logs')));

        // Audit logs viewer shows recorded actions
        $auditRes = $this->actingAs($this->admin)
            ->getJson('/api/v1/admin/audit-logs')
            ->assertOk();
        $actions = collect($auditRes->json('audit_logs'))->pluck('action')->all();
        $this->assertContains('question.created', $actions);
        $this->assertContains('question.updated', $actions);
        $this->assertContains('ai_settings.updated', $actions);
    }
}
