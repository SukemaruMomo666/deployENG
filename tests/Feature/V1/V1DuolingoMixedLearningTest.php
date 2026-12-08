<?php

namespace Tests\Feature\V1;

use App\Models\Question;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class V1DuolingoMixedLearningTest extends TestCase
{
    use RefreshDatabase;

    private User $learner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->learner = User::where('email', 'learner@englisharena.test')->firstOrFail();
    }

    public function test_modes_endpoint_returns_comprehensive_question_bank_stats(): void
    {
        $res = $this->actingAs($this->learner)
            ->getJson('/api/v1/learning/modes')
            ->assertOk()
            ->assertJsonPath('modes.0.id', 'mixed')
            ->assertJsonStructure([
                'modes',
                'levels',
                'question_bank_stats' => [
                    'total',
                    'by_mode',
                    'by_level',
                    'by_difficulty',
                    'by_category',
                ],
            ]);

        $stats = $res->json('question_bank_stats');
        $this->assertGreaterThanOrEqual(400, (int) ($stats['total'] ?? 0));

        foreach ([
            'multiple_choice',
            'true_false',
            'fill_blank',
            'grammar_correction',
            'vocabulary_matching',
            'sentence_arrangement',
            'listening',
            'speaking',
            'vocabulary',
            'timed',
        ] as $mode) {
            $this->assertGreaterThanOrEqual(30, (int) ($stats['by_mode'][$mode] ?? 0), "Expected >= 30 questions for mode {$mode}");
        }
    }

    public function test_mixed_mode_picks_diverse_modes_filtered_by_chosen_level_and_toggles(): void
    {
        $res = $this->actingAs($this->learner)
            ->postJson('/api/v1/learning/sessions', [
                'mode' => 'mixed',
                'language_level' => 'beginner',
                'count' => 8,
                'include_listening' => true,
                'include_speaking' => true,
            ])
            ->assertCreated();

        $questions = collect($res->json('questions'));
        $this->assertCount(8, $questions);
        $this->assertTrue($questions->every(fn ($q) => ($q['language_level'] ?? '') === 'beginner'));
        $this->assertGreaterThanOrEqual(5, $questions->pluck('mode')->unique()->count());

        // Excluding speaking & listening works cleanly
        $quietRes = $this->actingAs($this->learner)
            ->postJson('/api/v1/learning/sessions', [
                'mode' => 'mixed',
                'language_level' => 'intermediate',
                'count' => 8,
                'include_listening' => false,
                'include_speaking' => false,
            ])
            ->assertCreated();

        $quietModes = collect($quietRes->json('questions'))->pluck('mode');
        $this->assertFalse($quietModes->contains('speaking'));
        $this->assertFalse($quietModes->contains('listening'));
        $this->assertGreaterThanOrEqual(5, $quietModes->unique()->count());
        $this->assertGreaterThanOrEqual(400, Question::count());
    }

    public function test_regular_learning_sessions_allow_relaxed_duolingo_pacing_without_timeout(): void
    {
        $sessionRes = $this->actingAs($this->learner)
            ->postJson('/api/v1/learning/sessions', [
                'mode' => 'multiple_choice',
                'language_level' => 'beginner',
                'count' => 2,
            ])
            ->assertCreated();

        $sessionId = $sessionRes->json('session.id');
        $questionId = $sessionRes->json('questions.0.id');
        $question = Question::findOrFail($questionId);
        $expectedIndex = (int) ($question->correct_answer_json['index'] ?? 0);

        $this->actingAs($this->learner)
            ->postJson("/api/v1/learning/sessions/{$sessionId}/attempts", [
                'question_id' => $questionId,
                'answer' => ['index' => $expectedIndex],
                'timed_out' => false,
                'response_time_ms' => 120000, // 2 minutes without hitting a 30s timeout
            ])
            ->assertOk()
            ->assertJsonPath('timed_out', false)
            ->assertJsonPath('is_correct', true);
    }
}
