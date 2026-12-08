<?php

namespace Tests\Feature\V1;

use App\Models\LearningAttempt;
use App\Models\Question;
use App\Models\User;
use App\Services\AnswerEvaluationService;
use App\Services\QuestionSchemaValidator;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class V1LearningEngineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_question_schema_validator_and_modes_metadata_cover_all_8_types_and_5_levels(): void
    {
        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();

        $modesRes = $this->actingAs($learner)
            ->getJson('/api/v1/learning/modes')
            ->assertOk()
            ->assertJsonStructure([
                'modes',
                'levels',
                'categories',
                'recommendation' => ['recommended_level', 'rationale'],
            ]);

        $modeIds = collect($modesRes->json('modes'))->pluck('id')->all();
        foreach ([
            'multiple_choice',
            'true_false',
            'fill_blank',
            'grammar_correction',
            'vocabulary_matching',
            'sentence_arrangement',
            'listening',
            'speaking',
        ] as $requiredType) {
            $this->assertContains($requiredType, $modeIds);
        }

        $levelIds = collect($modesRes->json('levels'))->pluck('id')->all();
        $this->assertSame(
            ['beginner', 'elementary', 'intermediate', 'upper_intermediate', 'advanced'],
            $levelIds
        );

        // Validate schema rules
        $validator = app(QuestionSchemaValidator::class);
        $this->expectException(\InvalidArgumentException::class);
        $validator->validatePayload([
            'schema_version' => '1.0',
            'mode' => 'vocabulary_matching',
            'language_level' => 'intermediate',
            'correct_answer_json' => [],
        ]);
    }

    public function test_all_8_question_types_evaluate_on_backend_hide_answers_before_submit_and_persist_history(): void
    {
        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();

        // 1. Multiple Choice
        $mcQ = Question::where('mode', 'multiple_choice')->firstOrFail();
        $mcStart = $this->actingAs($learner)->postJson('/api/v1/learning/sessions', [
            'mode' => 'multiple_choice',
            'count' => 1,
        ])->assertCreated();
        $this->assertArrayNotHasKey('correct_answer_json', $mcStart->json('questions.0'));
        $this->assertArrayNotHasKey('explanation', $mcStart->json('questions.0'));

        $this->actingAs($learner)->postJson("/api/v1/learning/sessions/{$mcStart->json('session.id')}/attempts", [
            'question_id' => $mcQ->id,
            'answer' => ['index' => $mcQ->correct_answer_json['index'] ?? 0],
            'response_time_ms' => 3000,
        ]);

        // 2. True / False
        $tfQ = Question::where('mode', 'true_false')->firstOrFail();
        $tfEval = app(AnswerEvaluationService::class)->evaluate($tfQ, ['value' => $tfQ->correct_answer_json['value']]);
        $this->assertTrue($tfEval['is_correct']);

        // 3. Fill in the Blank
        $fbQ = Question::where('mode', 'fill_blank')->firstOrFail();
        $fbAccepted = $fbQ->correct_answer_json['accepted'][0];
        $fbEval = app(AnswerEvaluationService::class)->evaluate($fbQ, ['text' => strtoupper($fbAccepted).' ']);
        $this->assertTrue($fbEval['is_correct']);

        // 4. Grammar Correction
        $gcQ = Question::where('mode', 'grammar_correction')->firstOrFail();
        $gcEval = app(AnswerEvaluationService::class)->evaluate($gcQ, ['text' => $gcQ->correct_answer_json['accepted'][0]]);
        $this->assertTrue($gcEval['is_correct']);

        // 5. Vocabulary Matching via full session
        $vmStart = $this->actingAs($learner)->postJson('/api/v1/learning/sessions', [
            'mode' => 'vocabulary_matching',
            'count' => 1,
        ])->assertCreated();
        $vmQId = $vmStart->json('questions.0.id');
        $vmQ = Question::findOrFail($vmQId);
        $this->assertArrayHasKey('matching_prompts', $vmStart->json('questions.0'));

        $vmAttempt = $this->actingAs($learner)->postJson("/api/v1/learning/sessions/{$vmStart->json('session.id')}/attempts", [
            'question_id' => $vmQId,
            'answer' => ['pairs' => $vmQ->correct_answer_json['pairs']],
            'response_time_ms' => 4000,
        ])->assertOk();
        $this->assertTrue($vmAttempt->json('is_correct'));
        $this->assertNotEmpty($vmAttempt->json('explanation'));

        // 6. Sentence Arrangement
        $saQ = Question::where('mode', 'sentence_arrangement')->firstOrFail();
        $saEval = app(AnswerEvaluationService::class)->evaluate($saQ, ['order' => $saQ->correct_answer_json['order']]);
        $this->assertTrue($saEval['is_correct']);

        // 7. Listening Comprehension (verify original .wav asset attached)
        $lQ = Question::where('mode', 'listening')->whereNotNull('media_url')->firstOrFail();
        $this->assertStringStartsWith('/audio/listening/', $lQ->media_url);
        $lEval = app(AnswerEvaluationService::class)->evaluate($lQ, ['index' => $lQ->correct_answer_json['index'] ?? 0]);
        $this->assertTrue($lEval['is_correct']);

        // 8. Speaking Practice (text fallback + word-diff + confidence disclaimer)
        $spQ = Question::where('mode', 'speaking')->firstOrFail();
        $target = (string) ($spQ->correct_answer_json['target'] ?? $spQ->audio_text);
        $words = explode(' ', $target);
        $partial = implode(' ', array_slice($words, 0, max(1, (int) floor(count($words) / 2)))).' extra';
        $spEval = app(AnswerEvaluationService::class)->evaluate($spQ, ['transcript' => $partial]);
        $this->assertArrayHasKey('missing_words', $spEval['evaluation_meta']);
        $this->assertArrayHasKey('mismatched_words', $spEval['evaluation_meta']);
        $this->assertStringContainsString('phoneme-level', $spEval['evaluation_meta']['confidence_disclaimer']);

        // Complete Vocabulary Matching session and verify persisted history
        $this->actingAs($learner)->postJson("/api/v1/learning/sessions/{$vmStart->json('session.id')}/complete")
            ->assertOk();

        $this->actingAs($learner)
            ->getJson('/api/v1/learning/history')
            ->assertOk()
            ->assertJsonStructure(['sessions', 'attempts'])
            ->assertJsonFragment(['id' => $vmStart->json('session.id'), 'status' => 'completed']);
    }

    public function test_duplicate_submission_timer_expiration_and_adaptive_recommendations(): void
    {
        $learner = User::where('email', 'learner@englisharena.test')->firstOrFail();

        $start = $this->actingAs($learner)->postJson('/api/v1/learning/sessions', [
            'mode' => 'timed',
            'count' => 2,
        ])->assertCreated();

        $sessionId = $start->json('session.id');
        $q1Id = $start->json('questions.0.id');
        $q2Id = $start->json('questions.1.id');

        // Timer expiration marks timed_out=true, 0 pts, reveals explanation
        $timeoutRes = $this->actingAs($learner)
            ->postJson("/api/v1/learning/sessions/{$sessionId}/attempts", [
                'question_id' => $q1Id,
                'timed_out' => true,
                'response_time_ms' => 20000,
            ])->assertOk()
            ->assertJsonPath('is_correct', false)
            ->assertJsonPath('timed_out', true)
            ->assertJsonPath('points_awarded', 0);
        $this->assertNotEmpty($timeoutRes->json('explanation'));

        // Duplicate submission for same question in session rejected with 422
        $this->actingAs($learner)
            ->postJson("/api/v1/learning/sessions/{$sessionId}/attempts", [
                'question_id' => $q1Id,
                'answer' => ['value' => true],
            ])->assertStatus(422);

        // Adaptive recommendations reflect high accuracy on elementary/beginner attempts
        $elemQ = Question::where('language_level', 'elementary')->firstOrFail();
        LearningAttempt::where('user_id', $learner->id)->delete();
        for ($i = 0; $i < 4; $i++) {
            LearningAttempt::create([
                'user_id' => $learner->id,
                'question_id' => $elemQ->id,
                'submitted_answer_json' => ['value' => true],
                'is_correct' => true,
                'points_awarded' => 25,
                'response_time_ms' => 3000,
                'attempted_at' => now(),
            ]);
        }

        $rec = $this->actingAs($learner)
            ->getJson('/api/v1/learning/recommendations')
            ->assertOk();
        $this->assertEquals('intermediate', $rec->json('recommendation.recommended_level'));
        $this->assertEquals(100, $rec->json('recommendation.recent_accuracy_percent'));
    }
}
