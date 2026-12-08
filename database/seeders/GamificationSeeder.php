<?php

namespace Database\Seeders;

use App\Models\Achievement;
use App\Models\AiSetting;
use App\Models\Collectible;
use App\Models\Quest;
use App\Models\Season;
use App\Models\SeasonRanking;
use App\Models\Tier;
use App\Models\User;
use App\Models\UserCollectible;
use App\Models\UserFriendship;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class GamificationSeeder extends Seeder
{
    public function run(): void
    {
        $novice = Tier::where('slug', 'novice')->first();
        $apprentice = Tier::where('slug', 'apprentice')->first();
        $warrior = Tier::where('slug', 'warrior')->first();

        // Daily & Weekly Quests
        $quests = [
            ['code' => 'daily_learn_1', 'title' => 'Warm-Up Scholar', 'description' => 'Complete 1 learning session in any mode.', 'type' => 'learn_session', 'target_count' => 1, 'xp_reward' => 40, 'gems_reward' => 15, 'is_daily' => true, 'period' => 'daily'],
            ['code' => 'daily_grammar_3', 'title' => 'Grammar Builder', 'description' => 'Complete 3 grammar lessons today.', 'type' => 'grammar_lesson', 'target_count' => 3, 'xp_reward' => 60, 'gems_reward' => 20, 'is_daily' => true, 'period' => 'daily'],
            ['code' => 'daily_correct_20', 'title' => 'Sharp Mind', 'description' => 'Answer 20 questions accurately.', 'type' => 'correct_answer', 'target_count' => 20, 'xp_reward' => 75, 'gems_reward' => 25, 'is_daily' => true, 'period' => 'daily'],
            ['code' => 'daily_arena_win_1', 'title' => 'Arena Victor', 'description' => 'Win 1 match in the 1v1 Arena.', 'type' => 'arena_win', 'target_count' => 1, 'xp_reward' => 80, 'gems_reward' => 25, 'is_daily' => true, 'period' => 'daily'],
            ['code' => 'daily_speaking_1', 'title' => 'Voice Warm-Up', 'description' => 'Complete 1 speaking exercise.', 'type' => 'speaking_exercise', 'target_count' => 1, 'xp_reward' => 55, 'gems_reward' => 15, 'is_daily' => true, 'period' => 'daily'],
            ['code' => 'daily_boss_1', 'title' => 'Roleplay Challenger', 'description' => 'Finish 1 Weekend Boss roleplay scenario.', 'type' => 'boss_complete', 'target_count' => 1, 'xp_reward' => 85, 'gems_reward' => 30, 'is_daily' => true, 'period' => 'daily'],
            ['code' => 'weekly_lessons_5', 'title' => 'Weekly Fluency Marathon', 'description' => 'Complete 5 learning sessions this week.', 'type' => 'complete_session', 'target_count' => 5, 'xp_reward' => 180, 'gems_reward' => 50, 'is_daily' => false, 'period' => 'weekly'],
            ['code' => 'weekly_arena_wins_3', 'title' => 'Sunday Season Champion', 'description' => 'Win 3 live or AI 1v1 arena duels this week.', 'type' => 'arena_win', 'target_count' => 3, 'xp_reward' => 220, 'gems_reward' => 60, 'is_daily' => false, 'period' => 'weekly'],
            ['code' => 'weekly_boss_2', 'title' => 'Conversation Diplomat', 'description' => 'Finish 2 Boss Fight roleplay scenarios this week.', 'type' => 'boss_complete', 'target_count' => 2, 'xp_reward' => 200, 'gems_reward' => 55, 'is_daily' => false, 'period' => 'weekly'],
        ];
        foreach ($quests as $q) {
            Quest::updateOrCreate(['code' => $q['code']], $q);
        }

        // All 7 Core Achievements
        $achievements = [
            ['code' => 'first_lesson', 'title' => 'First Flight', 'description' => 'Complete your first English Arena learning session.', 'icon' => 'feather', 'accent_hex' => '#58CC02', 'xp_reward' => 35],
            ['code' => 'arena_victor', 'title' => 'Friendly Champion', 'description' => 'Win a 1v1 Arena match.', 'icon' => 'swords', 'accent_hex' => '#FF9600', 'xp_reward' => 60],
            ['code' => 'streak_7', 'title' => 'Seven-Day Flame', 'description' => 'Maintain a 7-day daily learning streak.', 'icon' => 'flame', 'accent_hex' => '#FF9600', 'xp_reward' => 90],
            ['code' => 'questions_100', 'title' => 'Century Scholar', 'description' => 'Complete 100 English practice questions.', 'icon' => 'book-open', 'accent_hex' => '#38BDF8', 'xp_reward' => 120],
            ['code' => 'speaking_milestone', 'title' => 'Confident Speaker', 'description' => 'Complete 3 speaking practice exercises.', 'icon' => 'mic', 'accent_hex' => '#58CC02', 'xp_reward' => 70],
            ['code' => 'boss_slayer', 'title' => 'Conversation Ace', 'description' => 'Complete a Weekend Boss Fight roleplay scenario.', 'icon' => 'crown', 'accent_hex' => '#FFC800', 'xp_reward' => 75],
            ['code' => 'apprentice_tier', 'title' => 'Tier Promotion Star', 'description' => 'Earn a promotion to Apprentice tier or higher.', 'icon' => 'sparkles', 'accent_hex' => '#38BDF8', 'xp_reward' => 50],
        ];
        foreach ($achievements as $a) {
            Achievement::updateOrCreate(['code' => $a['code']], $a);
        }

        // Collectibles
        $collectibles = [
            ['code' => 'owl_spectacles', 'name' => 'Golden Scholar Glasses', 'category' => 'Starter', 'description' => 'Arlo’s signature warm-yellow spectacles for bright learners.', 'unlock_hint' => 'Unlocked upon joining English Arena!', 'visual_type' => 'trophy', 'accent_hex' => '#FFC800', 'soft_hex' => '#FFF6CC'],
            ['code' => 'meadow_cup', 'name' => 'Emerald Word Cup', 'category' => 'Learning', 'description' => 'Awarded for completing your first learning session.', 'unlock_hint' => 'Complete 1 learning session.', 'visual_type' => 'trophy', 'accent_hex' => '#58CC02', 'soft_hex' => '#DFF7C8'],
            ['code' => 'sky_compass', 'name' => 'Skyway Arena Compass', 'category' => 'Arena', 'description' => 'Points straight toward top 1v1 sportsmanship and sharp answers.', 'unlock_hint' => 'Win your first 1v1 Arena match.', 'visual_type' => 'compass', 'accent_hex' => '#38BDF8', 'soft_hex' => '#E0F5FE'],
            ['code' => 'boss_crown', 'name' => 'Weekend Boss Crown', 'category' => 'Boss Fight', 'description' => 'Earned by mastering a real-world roleplay scenario.', 'unlock_hint' => 'Complete any Weekend Boss Fight.', 'visual_type' => 'crown', 'accent_hex' => '#FFC800', 'soft_hex' => '#FFF6CC'],
        ];
        foreach ($collectibles as $c) {
            Collectible::updateOrCreate(['code' => $c['code']], $c);
        }

        // AI Settings
        AiSetting::firstOrCreate([], [
            'provider' => 'gemini',
            'model' => 'gemini-2.0-flash',
            'temperature' => 0.45,
            'enabled' => true,
            'system_prompt_prefix' => 'You are Arlo, a warm, encouraging English learning coach for students and young adults.',
            'daily_generation_limit' => 50,
        ]);

        // Seed Active Sunday-to-Sunday Weekly Season #1
        $tz = config('gamification.leaderboard.season_timezone', 'UTC');
        $weekStart = now($tz)->startOfWeek(Carbon::SUNDAY);
        $weekEnd = $weekStart->copy()->addWeek();

        $season = Season::firstOrCreate(
            ['week_number' => 1],
            [
                'name' => 'Emerald Wing Season #1',
                'starts_at' => $weekStart,
                'ends_at' => $weekEnd,
                'is_active' => true,
            ]
        );

        if (! app()->environment('testing')) {
            // Production / Clean Local Mode: seed ONLY 1 fresh Administrator account (zero dummy learners/rankings)
            User::updateOrCreate(
                ['email' => env('ADMIN_EMAIL', 'admin@englisharena.id')],
                [
                    'name' => env('ADMIN_NAME', 'Super Admin'),
                    'password' => Hash::make(env('ADMIN_PASSWORD', 'AdminArena2026!')),
                    'role' => 'admin',
                    'xp' => 0,
                    'level' => 1,
                    'current_tier_id' => $novice?->id,
                    'daily_streak' => 0,
                    'longest_streak' => 0,
                    'last_activity_date' => null,
                    'gems' => 0,
                    'preferred_difficulty' => 'medium',
                ]
            );

            return;
        }

        // Testing environment only: seed historical preseason + deterministic test users
        $archivedSeason = Season::firstOrCreate(
            ['week_number' => 0],
            [
                'name' => 'Spring Meadow Preseason #0',
                'starts_at' => $weekStart->copy()->subWeek(),
                'ends_at' => $weekStart->copy(),
                'is_active' => false,
            ]
        );

        $learner = User::updateOrCreate(
            ['email' => 'learner@englisharena.test'],
            [
                'name' => 'Alex Rivera',
                'password' => Hash::make('Password123!'),
                'role' => 'learner',
                'xp' => 140,
                'level' => 2,
                'current_tier_id' => $novice?->id,
                'daily_streak' => 3,
                'longest_streak' => 5,
                'last_activity_date' => now()->toDateString(),
                'gems' => 75,
                'preferred_difficulty' => 'medium',
            ]
        );

        $rival = User::updateOrCreate(
            ['email' => 'rival@englisharena.test'],
            [
                'name' => 'Maya Chen',
                'password' => Hash::make('Password123!'),
                'role' => 'learner',
                'xp' => 340,
                'level' => 3,
                'current_tier_id' => $apprentice?->id,
                'daily_streak' => 6,
                'longest_streak' => 8,
                'last_activity_date' => now()->toDateString(),
                'gems' => 110,
                'preferred_difficulty' => 'medium',
            ]
        );

        $warriorUser = User::updateOrCreate(
            ['email' => 'soren@englisharena.test'],
            [
                'name' => 'Soren Lindqvist',
                'password' => Hash::make('Password123!'),
                'role' => 'learner',
                'xp' => 620,
                'level' => 5,
                'current_tier_id' => $warrior?->id,
                'daily_streak' => 11,
                'longest_streak' => 14,
                'last_activity_date' => now()->toDateString(),
                'gems' => 160,
                'preferred_difficulty' => 'hard',
            ]
        );

        $admin = User::updateOrCreate(
            ['email' => 'admin@englisharena.test'],
            [
                'name' => 'Elena Admin',
                'password' => Hash::make('Admin123!'),
                'role' => 'admin',
                'xp' => 1120,
                'level' => 8,
                'current_tier_id' => Tier::where('slug', 'elite')->first()?->id,
                'daily_streak' => 12,
                'longest_streak' => 15,
                'last_activity_date' => now()->toDateString(),
                'gems' => 240,
                'preferred_difficulty' => 'hard',
            ]
        );

        // Starter collectible for demo users
        $starter = Collectible::where('code', 'owl_spectacles')->first();
        if ($starter) {
            foreach ([$learner, $rival, $warriorUser, $admin] as $u) {
                UserCollectible::firstOrCreate(
                    ['user_id' => $u->id, 'collectible_id' => $starter->id],
                    ['unlocked_at' => now()]
                );
            }
        }

        // Seed weekly rankings & historical preseason archive rankings
        $rankingSeeds = [
            [$warriorUser, 620, 6, 1],
            [$rival, 340, 3, 1],
            [$learner, 140, 1, 0],
            [$admin, 280, 2, 0],
        ];
        foreach ($rankingSeeds as [$u, $xp, $wins, $losses]) {
            SeasonRanking::updateOrCreate(
                ['season_id' => $season->id, 'user_id' => $u->id],
                ['season_xp' => $xp, 'wins' => $wins, 'losses' => $losses]
            );
            SeasonRanking::updateOrCreate(
                ['season_id' => $archivedSeason->id, 'user_id' => $u->id],
                ['season_xp' => (int) round($xp * 0.7), 'wins' => max(0, $wins - 1), 'losses' => $losses]
            );
        }

        // Seed friend connections for Friends Leaderboard
        $friendPairs = [
            [$learner->id, $rival->id],
            [$learner->id, $warriorUser->id],
            [$rival->id, $admin->id],
        ];
        foreach ($friendPairs as [$u1, $u2]) {
            UserFriendship::firstOrCreate(['user_id' => $u1, 'friend_id' => $u2], ['status' => 'accepted']);
            UserFriendship::firstOrCreate(['user_id' => $u2, 'friend_id' => $u1], ['status' => 'accepted']);
        }
    }
}
