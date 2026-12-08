<?php

namespace Tests\Feature\V1;

use App\Models\Achievement;
use App\Models\DailyStreak;
use App\Models\LeaderboardEntry;
use App\Models\LeaderboardSeason;
use App\Models\Question;
use App\Models\Tier;
use App\Models\User;
use App\Models\UserStatistic;
use App\Models\XpTransaction;
use App\Services\LeaderboardService;
use App\Services\ProgressionService;
use App\Services\StreakService;
use App\Services\XpLedgerService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class V1GamificationProgressionTest extends TestCase
{
    use RefreshDatabase;

    private User $learner;
    private User $rival;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->learner = User::where('email', 'learner@englisharena.test')->firstOrFail();
        $this->rival = User::where('email', 'rival@englisharena.test')->firstOrFail();
    }

    public function test_xp_ledger_is_immutable_prevents_duplicates_and_promotes_across_all_eight_tiers(): void
    {
        $tiers = Tier::orderBy('sort_order')->pluck('name')->all();
        $this->assertSame([
            'Novice',
            'Apprentice',
            'Warrior',
            'Elite',
            'Master',
            'Grandmaster',
            'Legend',
            'Challenger',
        ], $tiers);

        $ledger = app(XpLedgerService::class);
        $txRes = $ledger->grant($this->learner, 'phase9:immutable:1', 100, 'lesson', 10, 'Grammar boost');
        $tx = $txRes['transaction'];

        // Immutability check: updating throws RuntimeException
        try {
            $tx->update(['xp_delta' => 9999]);
            $this->fail('Expected RuntimeException on updating XpTransaction');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('immutable', $e->getMessage());
        }

        // Immutability check: deleting throws RuntimeException
        try {
            $tx->delete();
            $this->fail('Expected RuntimeException on deleting XpTransaction');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('immutable', $e->getMessage());
        }

        // Duplicate idempotency key does not grant extra XP
        $dup = $ledger->grant($this->learner, 'phase9:immutable:1', 100, 'lesson', 10, 'Replay');
        $this->assertTrue($dup['duplicate']);
        $this->assertSame(0, $dup['xp_awarded']);

        // Promotion up to Challenger threshold
        $ledger->grant($this->learner, 'phase9:challenger:1', 7100, 'bonus', 1, 'Climb to Challenger');
        $this->assertSame('Challenger', $this->learner->fresh('tier')->tier->name);
    }

    public function test_timezone_aware_streaks_midnight_boundary_recovery_and_7_day_achievement(): void
    {
        $streaks = app(StreakService::class);

        // User sets timezone to America/New_York (UTC-5)
        $this->actingAs($this->learner)
            ->patchJson('/api/v1/progression/timezone', ['timezone' => 'America/New_York'])
            ->assertOk()
            ->assertJsonPath('timezone', 'America/New_York');

        $this->learner->refresh();

        // Simulate Day 1 at 2026-12-01 23:30 America/New_York (which is already Dec 2 in UTC!)
        $day1 = Carbon::create(2026, 12, 1, 23, 30, 0, 'America/New_York');
        $this->learner->update(['last_activity_date' => null, 'daily_streak' => 0]);
        DailyStreak::where('user_id', $this->learner->id)->delete();

        $r1 = $streaks->recordActivity($this->learner, 25, $day1);
        $this->assertSame(1, $r1['daily_streak']);
        $this->assertSame('America/New_York', $r1['timezone']);

        // Day 2 at 2026-12-02 22:15 New York -> increments cleanly without false UTC reset
        $day2 = Carbon::create(2026, 12, 2, 22, 15, 0, 'America/New_York');
        $r2 = $streaks->recordActivity($this->learner, 20, $day2);
        $this->assertSame(2, $r2['daily_streak']);

        // Recover yesterday (1 missed day) using a Streak Freeze
        $todayNy = now('America/New_York');
        $twoDaysAgoStr = $todayNy->copy()->subDays(2)->toDateString();
        DailyStreak::where('user_id', $this->learner->id)->delete();
        DailyStreak::create([
            'user_id' => $this->learner->id,
            'activity_date' => $twoDaysAgoStr,
            'xp_earned' => 40,
            'sessions_completed' => 1,
            'streak_count' => 6,
            'timezone' => 'America/New_York',
            'recovered' => false,
        ]);
        $this->learner->update([
            'daily_streak' => 6,
            'longest_streak' => 6,
            'streak_freezes' => 2,
            'last_activity_date' => $twoDaysAgoStr,
        ]);

        $rec = $this->actingAs($this->learner)
            ->postJson('/api/v1/progression/streak/recover')
            ->assertOk();
        $this->assertSame(6, $rec->json('recovery.daily_streak'));
        $this->assertSame(1, $rec->json('recovery.streak_freezes'));

        // Earn XP today to reach 7-day streak & unlock streak_7 achievement
        $this->learner->refresh();
        app(XpLedgerService::class)->grant($this->learner, 'phase9:streak7', 30, 'lesson', 1, 'Day 7');
        $unlocked = [];
        app(ProgressionService::class)->evaluateMilestones($this->learner->fresh('tier'), $unlocked);
        $this->assertGreaterThanOrEqual(7, $this->learner->fresh()->daily_streak);

        $achRes = $this->actingAs($this->learner)->getJson('/api/v1/achievements')->assertOk();
        $streak7 = collect($achRes->json('achievements'))->firstWhere('code', 'streak_7');
        $this->assertTrue((bool) $streak7['unlocked']);
    }

    public function test_daily_and_weekly_quests_and_all_seven_achievements_claim_idempotently(): void
    {
        $questsRes = $this->actingAs($this->learner)->getJson('/api/v1/quests')->assertOk();
        $this->assertGreaterThanOrEqual(5, count($questsRes->json('daily_quests')));
        $this->assertGreaterThanOrEqual(3, count($questsRes->json('weekly_quests')));

        $prog = app(ProgressionService::class);
        $prog->incrementQuestProgress($this->learner, 'speaking_exercise', 1);

        $updatedQuests = $this->actingAs($this->learner)->getJson('/api/v1/quests')->assertOk();
        $speakingQuest = collect($updatedQuests->json('daily_quests'))->firstWhere('code', 'daily_speaking_1');
        $this->assertTrue((bool) $speakingQuest['completed']);

        $beforeXp = $this->learner->fresh()->xp;
        $claim1 = $this->actingAs($this->learner)
            ->postJson("/api/v1/quests/{$speakingQuest['id']}/claim")
            ->assertOk()
            ->assertJsonPath('duplicate', false);
        $this->assertSame($beforeXp + $claim1->json('xp_awarded'), $this->learner->fresh()->xp);

        // Repeat quest claim returns duplicate=true, xp_awarded=0
        $this->actingAs($this->learner)
            ->postJson("/api/v1/quests/{$speakingQuest['id']}/claim")
            ->assertOk()
            ->assertJsonPath('duplicate', true)
            ->assertJsonPath('xp_awarded', 0);

        // Verify all 7 core achievements exist & milestone claim is idempotent
        $allAchievements = Achievement::pluck('code')->all();
        foreach (['first_lesson', 'arena_victor', 'streak_7', 'questions_100', 'speaking_milestone', 'apprentice_tier', 'boss_slayer'] as $code) {
            $this->assertContains($code, $allAchievements);
        }

        // Trigger questions_100 milestone
        UserStatistic::where('user_id', $this->learner->id)->update(['questions_answered' => 100]);
        $achList = $this->actingAs($this->learner)->getJson('/api/v1/achievements')->assertOk();
        $q100 = collect($achList->json('achievements'))->firstWhere('code', 'questions_100');
        $this->assertTrue((bool) $q100['unlocked']);

        $xpBeforeAch = $this->learner->fresh()->xp;
        $c1 = $this->actingAs($this->learner)
            ->postJson("/api/v1/achievements/{$q100['id']}/claim")
            ->assertOk()
            ->assertJsonPath('duplicate', false);
        $this->assertSame((int) $q100['xp_reward'], $c1->json('xp_awarded'));
        $this->assertSame($xpBeforeAch + $q100['xp_reward'], $this->learner->fresh()->xp);

        $this->actingAs($this->learner)
            ->postJson("/api/v1/achievements/{$q100['id']}/claim")
            ->assertOk()
            ->assertJsonPath('duplicate', true)
            ->assertJsonPath('xp_awarded', 0);
    }

    public function test_leaderboards_support_periods_friends_tie_breakers_and_sunday_season_archive(): void
    {
        // Weekly Global
        $this->actingAs($this->learner)
            ->getJson('/api/v1/leaderboards?period=weekly&scope=global')
            ->assertOk()
            ->assertJsonPath('period', 'weekly')
            ->assertJsonPath('scope', 'global');

        // Monthly Global & All-Time Friends
        $this->actingAs($this->learner)
            ->getJson('/api/v1/leaderboards?period=monthly&scope=global')
            ->assertOk()
            ->assertJsonPath('period', 'monthly');

        $friendsRes = $this->actingAs($this->learner)
            ->getJson('/api/v1/leaderboards?period=all_time&scope=friends')
            ->assertOk()
            ->assertJsonPath('period', 'all_time')
            ->assertJsonPath('scope', 'friends');

        $friendIds = collect($friendsRes->json('entries'))->pluck('user_id')->all();
        $this->assertContains($this->learner->id, $friendIds);
        $this->assertContains($this->rival->id, $friendIds);

        // Deterministic tie-breaker: equal XP sorts higher wins first
        $activeSeason = app(LeaderboardService::class)->ensureActiveWeeklySeason();
        LeaderboardEntry::where('leaderboard_season_id', $activeSeason->id)
            ->where('user_id', $this->learner->id)
            ->update(['season_xp' => 500, 'wins' => 10]);
        LeaderboardEntry::where('leaderboard_season_id', $activeSeason->id)
            ->where('user_id', $this->rival->id)
            ->update(['season_xp' => 500, 'wins' => 2]);

        $tieRes = $this->actingAs($this->learner)
            ->getJson('/api/v1/leaderboards?period=weekly&scope=friends')
            ->assertOk();
        $learnerRank = collect($tieRes->json('entries'))->firstWhere('user_id', $this->learner->id)['rank'];
        $rivalRank = collect($tieRes->json('entries'))->firstWhere('user_id', $this->rival->id)['rank'];
        $this->assertLessThan($rivalRank, $learnerRank);

        // Sunday season rotation archives old season WITHOUT deleting its entries and creates a new active season
        $oldEntriesCount = LeaderboardEntry::where('leaderboard_season_id', $activeSeason->id)->count();
        $rotation = app(LeaderboardService::class)->rotateWeeklySeason(Carbon::now()->next(Carbon::SUNDAY)->startOfDay());

        $this->assertSame($activeSeason->id, $rotation['archived_season_id']);
        $this->assertFalse((bool) $activeSeason->fresh()->is_active);
        $this->assertNotNull($activeSeason->fresh()->archived_at);
        $this->assertSame($oldEntriesCount, LeaderboardEntry::where('leaderboard_season_id', $activeSeason->id)->count());
        $this->assertTrue((bool) $rotation['new_season']->is_active);
    }
}
