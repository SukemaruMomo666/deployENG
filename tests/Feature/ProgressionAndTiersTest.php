<?php

namespace Tests\Feature;

use App\Models\Tier;
use App\Models\User;
use App\Services\ProgressionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgressionAndTiersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_eight_tiers_exist_in_exact_order(): void
    {
        $names = Tier::orderBy('sort_order')->pluck('name')->all();

        $this->assertSame([
            'Novice',
            'Apprentice',
            'Warrior',
            'Elite',
            'Master',
            'Grandmaster',
            'Legend',
            'Challenger',
        ], $names);
    }

    public function test_xp_award_promotes_user_from_novice_to_apprentice(): void
    {
        $user = User::where('email', 'learner@englisharena.test')->firstOrFail();
        $this->assertSame('Novice', $user->tier->name);

        $service = app(ProgressionService::class);
        $result = $service->awardXp($user, 100, 'test', 'Tier promotion check');

        $this->assertTrue($result['tier_promoted']);
        $this->assertSame('Apprentice', $result['tier']->name);
        $this->assertSame(240, $user->fresh()->xp);
    }

    public function test_repeated_dashboard_and_quest_progress_updates_same_day_succeed(): void
    {
        $user = User::where('email', 'learner@englisharena.test')->firstOrFail();

        $this->actingAs($user)->getJson('/api/dashboard')->assertOk();
        $this->actingAs($user)->getJson('/api/dashboard')->assertOk();

        $service = app(ProgressionService::class);
        $service->incrementQuestProgress($user, 'correct_answer', 1);
        $service->incrementQuestProgress($user, 'correct_answer', 1);

        $this->actingAs($user)->getJson('/api/dashboard')->assertOk();
    }
}
