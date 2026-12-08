<?php

namespace Tests\Feature\V1;

use App\Models\AdminAuditLog;
use App\Models\AiSetting;
use App\Models\Question;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class V1AdminAiKeyAndBulkImportTest extends TestCase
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

    public function test_admin_can_save_mask_test_and_clear_encrypted_gemini_api_key(): void
    {
        $rawKey = 'AIzaSyTestSecretKey987654321';

        $res = $this->actingAs($this->admin)
            ->patchJson('/api/v1/admin/ai-settings', [
                'provider' => 'gemini',
                'model' => 'gemini-2.5-flash',
                'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
                'api_key' => $rawKey,
                'enabled' => true,
            ])
            ->assertOk()
            ->assertJsonPath('settings.has_api_key', true)
            ->assertJsonPath('settings.api_key_source', 'database')
            ->assertJsonPath('settings.gemini_configured', true);

        // Plaintext key must NEVER appear in API response or audit log
        $this->assertStringNotContainsString($rawKey, $res->getContent());
        $this->assertStringStartsWith('AIza', (string) $res->json('settings.api_key_masked'));

        $stored = AiSetting::firstOrFail();
        $this->assertNotEquals($rawKey, $stored->api_key_encrypted);
        $this->assertSame($rawKey, $stored->getDecryptedApiKey());

        $audit = AdminAuditLog::latest('id')->firstOrFail();
        $this->assertNotNull($audit->after_json);
        $this->assertStringNotContainsString($rawKey, json_encode($audit->after_json));

        // Live API test with mocked Gemini response
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'OK']]]],
                ],
            ], 200),
        ]);

        $this->actingAs($this->admin)
            ->postJson('/api/v1/admin/ai-settings/test', [
                'model' => 'gemini-2.5-flash',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status', 'connected');

        // Clear stored API key
        $this->actingAs($this->admin)
            ->patchJson('/api/v1/admin/ai-settings', [
                'clear_api_key' => true,
            ])
            ->assertOk()
            ->assertJsonPath('settings.has_api_key', false);

        $this->assertNull(AiSetting::firstOrFail()->api_key_encrypted);
    }

    public function test_non_admin_cannot_access_ai_key_test_or_bulk_question_import(): void
    {
        $this->actingAs($this->learner)
            ->postJson('/api/v1/admin/ai-settings/test', [])
            ->assertForbidden();

        $this->actingAs($this->learner)
            ->postJson('/api/v1/admin/questions/import', ['questions' => []])
            ->assertForbidden();
    }

    public function test_admin_can_bulk_import_bilingual_questions_and_skip_duplicates(): void
    {
        $beforeCount = Question::count();
        $samplePrompt = 'Choose the natural response: "How have you been?"';

        $item = [
            'category_slug' => 'daily-conversations',
            'mode' => 'multiple_choice',
            'difficulty' => 'easy',
            'language_level' => 'beginner',
            'prompt' => $samplePrompt,
            'context_sentence' => 'Friend: How have you been lately?',
            'options' => [
                "I've been doing great, thanks!",
                'I am yesterday fine.',
                'How is you today?',
                'No problem never.',
            ],
            'correct_index' => 0,
            'explanation' => 'Use "I\'ve been doing great" to respond naturally.',
            'indonesian_translation' => 'Kabarku sangat baik, terima kasih!',
            'indonesian_explanation' => 'Gunakan "I\'ve been doing great" agar terdengar natural.',
        ];

        $this->actingAs($this->admin)
            ->postJson('/api/v1/admin/questions/import', [
                'questions' => [$item, $item], // Second identical prompt skipped as duplicate
            ])
            ->assertCreated()
            ->assertJsonPath('imported_count', 1)
            ->assertJsonPath('skipped_count', 1);

        $this->assertSame($beforeCount + 1, Question::count());
        $this->assertGreaterThanOrEqual(160, Question::count());
    }
}
