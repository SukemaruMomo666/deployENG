<?php

namespace Tests\Feature\V1;

use App\Jobs\GenerateAiQuestionsJob;
use App\Models\AiGenerationLog;
use App\Models\BossScenario;
use App\Models\LearningAttempt;
use App\Models\Question;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class V1GeminiAiIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Cache::flush();
    }

    public function test_configured_gemini_generates_validated_questions_tracks_tokens_caches_and_never_exposes_key(): void
    {
        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();
        Config::set('services.gemini.api_key', 'secret-gemini-xyz-987');

        $status = $this->actingAs($learner)->getJson('/api/v1/ai/status')->assertOk();
        $status->assertJsonPath('gemini_configured', true)
            ->assertJsonPath('prompt_version', 'v1.0');
        $this->assertStringNotContainsString('secret-gemini-xyz-987', $status->getContent());

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'questions' => [[
                                    'prompt' => 'Which sentence correctly uses "used to" for a past habit?',
                                    'context_sentence' => 'Think about routines that stopped in the past.',
                                    'options' => [
                                        'I used to ride my bike to school.',
                                        'I use to riding my bike to school.',
                                        'I am used to ride my bike yesterday.',
                                        'I used to rode my bike.',
                                    ],
                                    'correct_index' => 0,
                                    'explanation' => '"Used to + base verb" describes past habits that no longer happen.',
                                    'learning_objective' => 'Express past habits with "used to".',
                                ]],
                            ]),
                        ]],
                    ],
                ]],
                'usageMetadata' => ['totalTokenCount' => 312],
            ], 200),
        ]);

        $payload = [
            'category' => 'grammar',
            'difficulty' => 'medium',
            'learning_level' => 'intermediate',
            'count' => 1,
            'learning_objectives' => 'Past habits with used to',
        ];

        $first = $this->actingAs($learner)
            ->postJson('/api/v1/ai/questions/generate', $payload)
            ->assertOk()
            ->assertJsonPath('source', 'gemini')
            ->assertJsonPath('prompt_version', 'v1.0')
            ->assertJsonPath('tokens_used', 312)
            ->assertJsonPath('questions.0.correct_index', 0);

        $this->assertDatabaseHas('ai_generation_logs', [
            'user_id' => $learner->id,
            'status' => 'success',
            'tokens_used' => 312,
        ]);

        // Second identical request hits cache -> HTTP sent only once
        $second = $this->actingAs($learner)
            ->postJson('/api/v1/ai/questions/generate', $payload)
            ->assertOk()
            ->assertJsonPath('cached', true);

        $this->assertSame($first->json('questions.0.prompt'), $second->json('questions.0.prompt'));
        Http::assertSentCount(1);
    }

    public function test_malformed_unsafe_and_duplicate_ai_outputs_are_rejected_and_fall_back_safely(): void
    {
        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();
        $existingPrompt = Question::value('prompt');
        Config::set('services.gemini.api_key', 'secret-gemini-xyz-987');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'questions' => [
                                    [
                                        'prompt' => '<script>alert(1)</script> bad prompt',
                                        'options' => ['A', 'B', 'C', 'D'],
                                        'correct_index' => 0,
                                        'explanation' => 'Unsafe xss payload.',
                                    ],
                                    [
                                        'prompt' => $existingPrompt,
                                        'options' => ['Opt 1', 'Opt 2', 'Opt 3', 'Opt 4'],
                                        'correct_index' => 0,
                                        'explanation' => 'Duplicate prompt check.',
                                    ],
                                    [
                                        'prompt' => 'Malformed missing options item',
                                        'options' => ['Only two', 'Options'],
                                        'correct_index' => 0,
                                        'explanation' => 'Too few options.',
                                    ],
                                ],
                            ]),
                        ]],
                    ],
                ]],
                'usageMetadata' => ['totalTokenCount' => 140],
            ], 200),
        ]);

        $res = $this->actingAs($learner)
            ->postJson('/api/v1/ai/questions/generate', [
                'category' => 'conversation',
                'difficulty' => 'easy',
                'learning_level' => 'beginner',
                'count' => 1,
            ])->assertOk()
            ->assertJsonPath('source', 'fallback');

        $this->assertSame(3, $res->json('rejected_count'));
        $this->assertNotEmpty($res->json('questions.0.prompt'));
        $this->assertDatabaseHas('ai_generation_logs', [
            'user_id' => $learner->id,
            'status' => 'rejected_output',
        ]);
    }

    public function test_gemini_http_failure_retries_sanitizes_key_logs_failure_and_falls_back(): void
    {
        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();
        Config::set('services.gemini.api_key', 'top-secret-key-000');
        Config::set('ai.gemini.max_retries', 1);
        Config::set('ai.gemini.retry_backoff_ms', 0);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => 'upstream'], 503),
        ]);

        $res = $this->actingAs($learner)
            ->postJson('/api/v1/ai/questions/generate', [
                'category' => 'scenario',
                'difficulty' => 'medium',
                'count' => 1,
            ])->assertOk()
            ->assertJsonPath('source', 'fallback');

        Http::assertSentCount(2);
        $this->assertCount(1, $res->json('questions'));
        $failedLog = AiGenerationLog::where('status', 'failed')->latest('id')->first();
        $this->assertNotNull($failedLog);
        $this->assertStringNotContainsString('top-secret-key-000', (string) $failedLog->error_message);
    }

    public function test_ai_feedback_adaptive_plan_queued_generation_and_all_six_roleplay_scenarios(): void
    {
        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();
        $rival = User::where('email', 'rival@englisharena.test')->firstOrFail();
        $admin = User::where('email', 'admin@englisharena.test')->firstOrFail();

        // 1. Feedback fallback works cleanly with structured output
        $feedback = $this->actingAs($learner)
            ->postJson('/api/v1/ai/feedback', [
                'sentence' => 'he go to school yesterday',
                'target_word' => 'yesterday',
                'learning_level' => 'beginner',
            ])->assertOk()
            ->assertJsonStructure([
                'source',
                'prompt_version',
                'corrected_sentence',
                'grammar_explanation',
                'vocabulary_explanation',
                'natural_alternatives',
                'learning_tip',
            ]);
        $this->assertStringContainsString('went', $feedback->json('corrected_sentence'));

        // 2. Adaptive study plan based on user performance
        $q = Question::firstOrFail();
        LearningAttempt::create([
            'user_id' => $learner->id,
            'question_id' => $q->id,
            'submitted_answer_json' => ['index' => 3],
            'is_correct' => false,
            'points_awarded' => 0,
            'response_time_ms' => 4000,
            'attempted_at' => now(),
        ]);

        $this->actingAs($learner)
            ->getJson('/api/v1/ai/adaptive-plan')
            ->assertOk()
            ->assertJsonStructure([
                'next_difficulty',
                'weak_topics',
                'revision_questions',
                'recommended_lessons',
                'rationale',
            ]);

        // 3. Queued async generation & ownership protection
        Queue::fake();
        $queued = $this->actingAs($learner)
            ->postJson('/api/v1/ai/questions/generate', [
                'category' => 'vocabulary',
                'count' => 2,
                'async' => true,
            ])->assertStatus(202)
            ->assertJsonStructure(['job_id', 'status']);

        Queue::assertPushed(GenerateAiQuestionsJob::class);
        $jobId = $queued->json('job_id');

        $this->actingAs($rival)->getJson("/api/v1/ai/jobs/{$jobId}")->assertForbidden();

        // Execute job synchronously to confirm polling result
        (new GenerateAiQuestionsJob($jobId, $learner->id, 'vocabulary', 'medium', 'intermediate', 2))
            ->handle(app(\App\Services\Ai\AiQuestionGenerationService::class));

        $this->actingAs($learner)
            ->getJson("/api/v1/ai/jobs/{$jobId}")
            ->assertOk()
            ->assertJsonPath('status', 'completed')
            ->assertJsonCount(2, 'result.questions');

        // 4. All 6 roleplay scenarios seeded and interactive shopping turn logged
        $slugs = BossScenario::where('is_active', true)->pluck('slug')->all();
        foreach (['airport', 'cafe', 'hotel', 'job_interview', 'shopping', 'daily_life'] as $requiredScenario) {
            $this->assertContains($requiredScenario, $slugs);
        }

        $bossStart = $this->actingAs($learner)
            ->postJson('/api/v1/boss/sessions', ['scenario_slug' => 'shopping'])
            ->assertCreated();
        $this->actingAs($learner)
            ->postJson("/api/v1/boss/sessions/{$bossStart->json('session.id')}/messages", [
                'message' => 'Could I exchange this medium sweater for a large, please?',
            ])->assertOk()
            ->assertJsonStructure(['coach_tip', 'session' => ['messages']]);

        // 5. Admin prompt catalog & learner 403 check
        $this->actingAs($learner)->getJson('/api/v1/admin/ai-prompts')->assertForbidden();
        $this->actingAs($admin)
            ->getJson('/api/v1/admin/ai-prompts')
            ->assertOk()
            ->assertJsonPath('version', 'v1.0');
    }
}
