<?php

namespace Tests\Feature\V1;

use App\Models\CefrModule;
use App\Models\ConversationScenario;
use App\Models\IndonesianChallenge;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class V1BilingualAndCoupleUpgradeTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $partner;
    private User $outsider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->owner = User::where('email', 'learner@englisharena.test')->firstOrFail();
        $this->partner = User::where('email', 'rival@englisharena.test')->firstOrFail();
        $this->outsider = User::factory()->create(['email' => 'outsider.bilingual@englisharena.test']);
    }

    public function test_indonesian_first_defaults_and_persistent_user_preferences(): void
    {
        $me = $this->actingAs($this->owner)->getJson('/api/v1/auth/me')->assertOk();
        $this->assertSame('id', $me->json('user.preferences.ui_language'));
        $this->assertSame('id', $me->json('user.preferences.locale'));

        $updated = $this->actingAs($this->owner)
            ->patchJson('/api/v1/users/me/profile', [
                'ui_language' => 'en',
                'english_variety' => 'uk',
                'show_translations_default' => false,
                'immersion_mode' => true,
            ])
            ->assertOk();

        $this->assertSame('en', $updated->json('user.preferences.ui_language'));
        $this->assertSame('uk', $updated->json('user.preferences.english_variety'));
        $this->assertFalse($updated->json('user.preferences.show_translations_default'));
        $this->assertTrue($updated->json('user.preferences.immersion_mode'));
    }

    public function test_cefr_curriculum_us_uk_registers_and_indonesian_challenges(): void
    {
        // All 6 CEFR levels & 13 tracks + completion updates data-driven summary
        $cefr = $this->actingAs($this->owner)->getJson('/api/v1/curriculum/cefr')->assertOk();
        $this->assertSame(['A1', 'A2', 'B1', 'B2', 'C1', 'C2'], $cefr->json('levels'));
        $this->assertCount(13, $cefr->json('tracks'));
        $this->assertGreaterThanOrEqual(13, count($cefr->json('modules')));

        $module = CefrModule::firstOrFail();
        $this->actingAs($this->owner)
            ->postJson("/api/v1/curriculum/cefr/{$module->id}/complete", [
                'practice_score_pct' => 100,
                'assessment_score_pct' => 100,
            ])
            ->assertOk()
            ->assertJsonStructure(['progress', 'xp_awarded', 'summary' => ['cefr_estimate', 'proficiency_note_id']]);

        // US vs UK 5 categories
        $usUk = $this->actingAs($this->owner)->getJson('/api/v1/curriculum/us-uk')->assertOk();
        $this->assertSame(['vocabulary', 'spelling', 'pronunciation', 'expressions', 'cultural_context'], $usUk->json('categories'));
        $this->assertGreaterThanOrEqual(15, count($usUk->json('items')));

        // 9 Register categories
        $regs = $this->actingAs($this->owner)->getJson('/api/v1/curriculum/registers')->assertOk();
        $this->assertCount(9, $regs->json('categories'));
        $this->assertGreaterThanOrEqual(16, count($regs->json('items')));

        // 13 Indonesian challenge topics + practice submission
        $idCh = $this->actingAs($this->owner)->getJson('/api/v1/curriculum/indonesian-challenges')->assertOk();
        $this->assertCount(13, $idCh->json('challenges'));

        $challenge = IndonesianChallenge::firstOrFail();
        $this->actingAs($this->owner)
            ->postJson("/api/v1/curriculum/indonesian-challenges/{$challenge->id}/practice", [
                'selected_index' => (int) ($challenge->practice_question_json['correct_index'] ?? 0),
            ])
            ->assertOk()
            ->assertJsonPath('is_correct', true);
    }

    public function test_17_conversation_simulator_scenarios_and_owl_tutor(): void
    {
        $list = $this->actingAs($this->owner)->getJson('/api/v1/conversations/scenarios')->assertOk();
        $this->assertCount(17, $list->json('scenarios'));

        $scenario = ConversationScenario::where('slug', 'talking_to_partner')->firstOrFail();
        $start = $this->actingAs($this->owner)
            ->postJson('/api/v1/conversations/sessions', [
                'scenario_slug' => $scenario->slug,
                'difficulty' => 'intermediate',
                'variety' => 'uk',
                'style' => 'casual',
            ])
            ->assertCreated();

        $sessionId = $start->json('session.id');

        // Outsider IDOR blocked
        $this->actingAs($this->outsider)->getJson("/api/v1/conversations/sessions/{$sessionId}")->assertForbidden();

        // Learner turn + complete
        $this->actingAs($this->owner)
            ->postJson("/api/v1/conversations/sessions/{$sessionId}/messages", [
                'message' => 'I had a busy day at work, thank you for asking!',
            ])
            ->assertOk()
            ->assertJsonStructure(['turn_feedback' => ['partner_reply', 'grammar_correction', 'indonesian_explanation']]);

        $this->actingAs($this->owner)
            ->postJson("/api/v1/conversations/sessions/{$sessionId}/complete")
            ->assertOk()
            ->assertJsonStructure(['session' => ['evaluation_json' => ['indonesian_summary']], 'xp_awarded']);

        // Owl Coach Indonesian Tutor
        $tutorRes = $this->actingAs($this->owner)
            ->postJson('/api/v1/ai/tutor', [
                'question' => 'apartment vs flat',
                'mode' => 'us_uk',
            ])
            ->assertOk()
            ->assertJsonStructure(['answer_id', 'natural_expressions', 'recommended_practice']);

        $this->assertStringContainsString('flat', strtolower((string) $tutorRes->json('answer_id')));
    }

    public function test_private_couple_learning_invitation_activities_and_privacy_isolation(): void
    {
        $ownerXpBefore = $this->owner->xp;

        // Owner creates private group
        $create = $this->actingAs($this->owner)
            ->postJson('/api/v1/couple/create', ['name' => 'Tim Belajar Kami'])
            ->assertCreated();
        $inviteCode = $create->json('group.invite_code');
        $this->assertNotEmpty($inviteCode);

        // Self-join blocked cleanly
        $this->actingAs($this->owner)
            ->postJson('/api/v1/couple/join', ['invite_code' => $inviteCode])
            ->assertStatus(422);

        // Partner joins via invite code
        $joined = $this->actingAs($this->partner)
            ->postJson('/api/v1/couple/join', ['invite_code' => $inviteCode])
            ->assertOk();
        $this->assertSame('active', $joined->json('group.status'));
        $this->assertCount(2, $joined->json('group.members'));

        $activityId = $joined->json('group.activities.0.id');

        // Outsider cannot see couple dashboard or submit couple activity
        $outsiderDash = $this->actingAs($this->outsider)->getJson('/api/v1/couple')->assertOk();
        $this->assertNull($outsiderDash->json('group'));

        $this->actingAs($this->outsider)
            ->postJson("/api/v1/couple/activities/{$activityId}/submit", ['answer' => ['index' => 0]])
            ->assertForbidden();

        // Owner & Partner submit activity + send note
        $this->actingAs($this->owner)
            ->postJson("/api/v1/couple/activities/{$activityId}/submit", ['answer' => ['index' => 0]])
            ->assertOk();

        $this->actingAs($this->partner)
            ->postJson("/api/v1/couple/activities/{$activityId}/submit", ['answer' => ['index' => 0]])
            ->assertOk()
            ->assertJsonPath('result.activity.status', 'completed');

        $this->actingAs($this->partner)
            ->postJson('/api/v1/couple/messages', ['body' => 'Semangat sayang!'])
            ->assertCreated();

        $this->assertGreaterThan($ownerXpBefore, $this->owner->fresh()->xp);
    }
}
