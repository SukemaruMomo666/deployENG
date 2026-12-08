<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearningModesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_sentence_arrangement_and_session_completion_are_server_validated(): void
    {
        $user = User::where('email', 'learner@englisharena.test')->firstOrFail();
        $startXp = $user->xp;

        $start = $this->actingAs($user)->postJson('/api/learn/sessions', [
            'mode' => 'sentence_arrangement',
            'count' => 2,
        ]);

        $start->assertCreated();
        $sessionId = $start->json('session.id');
        $questions = $start->json('questions');

        $this->assertNotEmpty($questions);
        // Ensure correct_answer_json is NEVER leaked before answering
        $this->assertArrayNotHasKey('correct_answer_json', $questions[0]);

        $qModel = Question::findOrFail($questions[0]['id']);
        $correctOrder = $qModel->correct_answer_json['order'];

        $ans = $this->actingAs($user)->postJson("/api/learn/sessions/{$sessionId}/answer", [
            'question_id' => $qModel->id,
            'answer' => ['order' => $correctOrder],
            'response_time_ms' => 4500,
        ]);

        $ans->assertOk()
            ->assertJsonPath('is_correct', true)
            ->assertJsonPath('mascot_mood', 'celebrating');

        $complete = $this->actingAs($user)->postJson("/api/learn/sessions/{$sessionId}/complete");
        $complete->assertOk();

        $this->assertGreaterThan($startXp, $user->fresh()->xp);
    }

    public function test_speaking_mode_evaluates_transcript_server_side(): void
    {
        $user = User::where('email', 'learner@englisharena.test')->firstOrFail();

        $start = $this->actingAs($user)->postJson('/api/learn/sessions', [
            'mode' => 'speaking',
            'count' => 1,
        ])->assertCreated();

        $sessionId = $start->json('session.id');
        $qId = $start->json('questions.0.id');
        $qModel = Question::findOrFail($qId);
        $target = $qModel->correct_answer_json['target'];

        $this->actingAs($user)->postJson("/api/learn/sessions/{$sessionId}/answer", [
            'question_id' => $qId,
            'answer' => ['transcript' => $target],
        ])->assertOk()->assertJsonPath('is_correct', true);
    }
}
