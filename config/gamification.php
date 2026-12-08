<?php

return [
    'tiers' => [
        ['name' => 'Novice', 'slug' => 'novice', 'sort_order' => 1, 'min_xp' => 0, 'max_xp' => 199, 'badge_color' => '#58CC02', 'soft_color' => '#DFF7C8', 'icon' => 'sprout'],
        ['name' => 'Apprentice', 'slug' => 'apprentice', 'sort_order' => 2, 'min_xp' => 200, 'max_xp' => 499, 'badge_color' => '#38BDF8', 'soft_color' => '#E0F5FE', 'icon' => 'feather'],
        ['name' => 'Warrior', 'slug' => 'warrior', 'sort_order' => 3, 'min_xp' => 500, 'max_xp' => 999, 'badge_color' => '#FFC800', 'soft_color' => '#FFF6CC', 'icon' => 'shield'],
        ['name' => 'Elite', 'slug' => 'elite', 'sort_order' => 4, 'min_xp' => 1000, 'max_xp' => 1799, 'badge_color' => '#FF9600', 'soft_color' => '#FFEED6', 'icon' => 'sparkles'],
        ['name' => 'Master', 'slug' => 'master', 'sort_order' => 5, 'min_xp' => 1800, 'max_xp' => 2999, 'badge_color' => '#46A302', 'soft_color' => '#DFF7C8', 'icon' => 'book-open'],
        ['name' => 'Grandmaster', 'slug' => 'grandmaster', 'sort_order' => 6, 'min_xp' => 3000, 'max_xp' => 4799, 'badge_color' => '#0284C7', 'soft_color' => '#E0F5FE', 'icon' => 'compass'],
        ['name' => 'Legend', 'slug' => 'legend', 'sort_order' => 7, 'min_xp' => 4800, 'max_xp' => 7199, 'badge_color' => '#FF7B7B', 'soft_color' => '#FFE4E4', 'icon' => 'award'],
        ['name' => 'Challenger', 'slug' => 'challenger', 'sort_order' => 8, 'min_xp' => 7200, 'max_xp' => null, 'badge_color' => '#FFC800', 'soft_color' => '#FFF6CC', 'icon' => 'crown'],
    ],

    'xp' => [
        'lesson_base' => 40,
        'correct_answer' => 10,
        'arena_win' => 80,
        'arena_draw' => 40,
        'arena_loss' => 25,
        'boss_base' => 80,
        'level_step' => 150,
    ],

    'streaks' => [
        'daily_min_xp' => 10,
        'grace_hours' => 4,
        'recovery_window_days' => 1,
        'default_freezes' => 2,
        'default_timezone' => 'UTC',
    ],

    'leaderboard' => [
        'reset_day' => 'sunday',
        'season_timezone' => env('LEADERBOARD_TIMEZONE', 'UTC'),
    ],
];
