<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArenaMatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_two_players_can_invite_join_play_round_and_update_hp_authoritatively(): void
    {
        $p1 = User::where('email', 'learner@englisharena.test')->firstOrFail();
        $p2 = User::where('email', 'rival@englisharena.test')->firstOrFail();

        $create = $this->actingAs($p1)->postJson('/api/arena/matchmake', [
            'mode' => 'private',
            'friendly_bet_note' => 'Loser buys coffee!',
        ])->assertCreated();

        $matchId = $create->json('match.id');
        $inviteCode = $create->json('match.invite_code');
        $this->assertSame('waiting', $create->json('match.status'));

        $join = $this->actingAs($p2)->postJson('/api/arena/join', [
            'invite_code' => $inviteCode,
        ])->assertOk();
        $this->assertSame('active', $join->json('match.status'));

        $qId = $join->json('match.current_question.id');
        $question = Question::findOrFail($qId);
        $correctIdx = (int) $question->correct_answer_json['index'];
        $wrongIdx = ($correctIdx + 1) % 4;

        // P1 answers right, P2 answers wrong -> P2 HP drops by 25
        $this->actingAs($p1)->postJson("/api/arena/matches/{$matchId}/round", [
            'round_number' => 1,
            'answer' => ['index' => $correctIdx],
            'time_ms' => 3000,
        ])->assertOk()->assertJsonPath('evaluation.is_correct', true);

        $r2 = $this->actingAs($p2)->postJson("/api/arena/matches/{$matchId}/round", [
            'round_number' => 1,
            'answer' => ['index' => $wrongIdx],
            'time_ms' => 4000,
        ])->assertOk();

        $r2->assertJsonPath('round_resolved', true)
            ->assertJsonPath('match.player1_hp', 100)
            ->assertJsonPath('match.player2_hp', 75)
            ->assertJsonPath('match.current_round', 2);
    }
}
