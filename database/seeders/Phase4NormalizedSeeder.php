<?php

namespace Database\Seeders;

use App\Models\AiGenerationLog;
use App\Models\Category;
use App\Models\DailyStreak;
use App\Models\LeaderboardEntry;
use App\Models\LeaderboardSeason;
use App\Models\LearningCategory;
use App\Models\LearningLesson;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\QuestionTag;
use App\Models\Season;
use App\Models\SeasonRanking;
use App\Models\Tier;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\UserPreference;
use App\Models\UserProfile;
use App\Models\UserStatistic;
use App\Models\UserTier;
use App\Models\XpTransaction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class Phase4NormalizedSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Sync Learning Categories & Lessons from base categories
        $catMap = [];
        $lessonMap = [];
        foreach (Category::orderBy('sort_order')->get() as $cat) {
            $lc = LearningCategory::updateOrCreate(
                ['slug' => $cat->slug],
                [
                    'name' => $cat->name,
                    'description' => $cat->description,
                    'icon' => $cat->icon,
                    'color_hex' => $cat->color_hex,
                    'sort_order' => $cat->sort_order,
                    'is_active' => $cat->is_active,
                ]
            );
            $catMap[$cat->id] = $lc->id;

            $l1 = LearningLesson::updateOrCreate(
                ['slug' => "{$cat->slug}-foundations"],
                [
                    'learning_category_id' => $lc->id,
                    'title' => "{$cat->name}: Core Foundations",
                    'description' => "Build strong fluency fundamentals in {$cat->name}.",
                    'difficulty' => 'easy',
                    'estimated_minutes' => 5,
                    'xp_reward' => 45,
                    'sort_order' => 1,
                    'is_published' => true,
                ]
            );
            $l2 = LearningLesson::updateOrCreate(
                ['slug' => "{$cat->slug}-mastery"],
                [
                    'learning_category_id' => $lc->id,
                    'title' => "{$cat->name}: Arena Mastery",
                    'description' => "High-precision drills for {$cat->name}.",
                    'difficulty' => 'medium',
                    'estimated_minutes' => 7,
                    'xp_reward' => 70,
                    'sort_order' => 2,
                    'is_published' => true,
                ]
            );
            $lessonMap[$cat->id] = [$l1->id, $l2->id];
        }

        // 2. Backfill Question relations, normalized QuestionOptions, and QuestionTags
        foreach (Question::all() as $question) {
            $lcId = $catMap[$question->category_id] ?? null;
            $lessonsForCat = $lessonMap[$question->category_id] ?? [];
            $llId = $lessonsForCat
                ? ($question->difficulty === 'easy' ? $lessonsForCat[0] : ($lessonsForCat[1] ?? $lessonsForCat[0]))
                : null;

            $question->update([
                'learning_category_id' => $question->learning_category_id ?? $lcId,
                'learning_lesson_id' => $question->learning_lesson_id ?? $llId,
            ]);

            $correctRaw = $question->correct_answer_json ?? [];
            $correctValues = is_array($correctRaw)
                ? collect($correctRaw)->flatten()->map(fn ($v) => strtolower(trim((string) $v)))->all()
                : [strtolower(trim((string) $correctRaw))];

            $options = $question->options_json ?? [];
            if (is_array($options) && $question->mode !== 'vocabulary_matching') {
                foreach (array_values($options) as $idx => $opt) {
                    $label = is_array($opt) ? (string) ($opt['label'] ?? $opt['text'] ?? json_encode($opt)) : (string) $opt;
                    $key = is_array($opt) && isset($opt['key']) ? (string) $opt['key'] : 'opt_'.($idx + 1);
                    $isCorrect = in_array(strtolower(trim($label)), $correctValues, true)
                        || in_array((string) $idx, $correctValues, true);

                    QuestionOption::updateOrCreate(
                        ['question_id' => $question->id, 'option_key' => $key],
                        [
                            'label' => Str::limit($label, 250, ''),
                            'is_correct' => $isCorrect,
                            'sort_order' => $idx,
                        ]
                    );
                }
            }

            foreach (array_unique([$question->mode, $question->difficulty]) as $tag) {
                QuestionTag::firstOrCreate([
                    'question_id' => $question->id,
                    'tag' => Str::slug((string) $tag),
                ]);
            }
        }

        // 3. Backfill User Profiles, Statistics, Preferences, Tiers, Streaks, Ledger & Notifications
        $defaultTier = Tier::orderBy('sort_order')->first();
        foreach (User::all() as $user) {
            $baseSlug = Str::slug($user->name ?: 'scholar');
            $username = "{$baseSlug}-{$user->id}";

            UserProfile::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'username' => $username,
                    'display_name' => $user->name,
                    'bio' => 'Practicing daily English mastery in the Arena.',
                    'avatar_url' => $user->avatar_url,
                    'avatar_disk' => 'public',
                    'english_level' => ($user->xp ?? 0) >= 500 ? 'intermediate' : 'beginner',
                    'daily_goal_minutes' => 15,
                ]
            );

            UserStatistic::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'total_xp' => $user->xp ?? 0,
                    'current_level' => $user->level ?? 1,
                    'last_studied_at' => now(),
                ]
            );

            UserPreference::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'preferred_difficulty' => $user->preferred_difficulty ?? 'medium',
                    'ui_language' => 'id',
                    'english_variety' => 'both',
                    'show_translations_default' => true,
                    'immersion_mode' => false,
                    'sound_enabled' => true,
                    'daily_reminders' => true,
                    'match_alerts' => true,
                    'reduced_motion' => false,
                ]
            );

            $tierId = $user->current_tier_id ?? $defaultTier?->id;
            if ($tierId && ! UserTier::where('user_id', $user->id)->exists()) {
                UserTier::create([
                    'user_id' => $user->id,
                    'tier_id' => $tierId,
                    'achieved_at' => now(),
                    'xp_at_achievement' => $user->xp ?? 0,
                    'is_current' => true,
                ]);
            }

            if (app()->environment('testing')) {
                $todayDate = now()->toDateString();
                if (! DailyStreak::where('user_id', $user->id)->whereDate('activity_date', $todayDate)->exists()) {
                    DailyStreak::create([
                        'user_id' => $user->id,
                        'activity_date' => $todayDate,
                        'xp_earned' => min(100, (int) ($user->xp ?? 0)),
                        'sessions_completed' => 1,
                        'streak_count' => max(1, (int) ($user->daily_streak ?? 1)),
                    ]);
                }

                if (($user->xp ?? 0) > 0) {
                    XpTransaction::firstOrCreate(
                        ['idempotency_key' => "seed:user:{$user->id}:initial_xp"],
                        [
                            'user_id' => $user->id,
                            'source_type' => 'seed_balance',
                            'source_id' => $user->id,
                            'xp_delta' => (int) $user->xp,
                            'gems_delta' => (int) ($user->gems ?? 0),
                            'balance_after_xp' => (int) $user->xp,
                            'description' => 'Initial English Arena profile balance',
                        ]
                    );
                }

                if (! UserNotification::where('user_id', $user->id)->exists()) {
                    UserNotification::create([
                        'user_id' => $user->id,
                        'type' => 'quest_ready',
                        'category' => 'Quests',
                        'title' => 'Daily Quest Ready!',
                        'message' => 'Complete 1 learning session for +40 bonus XP.',
                        'action_url' => '/quests',
                    ]);
                    UserNotification::create([
                        'user_id' => $user->id,
                        'type' => 'boss_open',
                        'category' => 'Boss Fight',
                        'title' => 'Weekend Boss Open',
                        'message' => 'Captain Clara awaits at the Airport Check-in scenario.',
                        'action_url' => '/boss-fight',
                    ]);
                }
            }
        }

        // 4. Sync Leaderboard Seasons & Entries (preserving archived historical rows)
        $tz = config('gamification.leaderboard.season_timezone', 'UTC');
        foreach (Season::orderBy('week_number')->get() as $season) {
            $lbSeason = LeaderboardSeason::updateOrCreate(
                ['slug' => 'season-'.$season->week_number],
                [
                    'name' => $season->name,
                    'period_type' => 'weekly',
                    'starts_at' => $season->starts_at,
                    'ends_at' => $season->ends_at,
                    'timezone' => $tz,
                    'is_active' => $season->is_active,
                    'archived_at' => $season->is_active ? null : ($season->ends_at ?? now()),
                ]
            );

            $rankings = SeasonRanking::with('user')
                ->where('season_id', $season->id)
                ->orderByDesc('season_xp')
                ->orderByDesc('wins')
                ->orderBy('user_id')
                ->get();

            foreach ($rankings as $idx => $ranking) {
                LeaderboardEntry::updateOrCreate(
                    [
                        'leaderboard_season_id' => $lbSeason->id,
                        'user_id' => $ranking->user_id,
                    ],
                    [
                        'tier_id' => $ranking->user?->current_tier_id ?? $defaultTier?->id,
                        'season_xp' => $ranking->season_xp,
                        'wins' => $ranking->wins,
                        'losses' => $ranking->losses,
                        'draws' => 0,
                        'rank_position' => $idx + 1,
                    ]
                );
            }
        }

        // 5. Seed initial AI log sample only during automated testing
        if (app()->environment('testing') && ! AiGenerationLog::exists()) {
            $adminId = User::where('role', 'admin')->value('id');
            AiGenerationLog::create([
                'user_id' => $adminId,
                'provider' => 'gemini',
                'model' => config('services.gemini.model', 'gemini-2.0-flash'),
                'feature' => 'question_generation',
                'prompt_hash' => hash('sha256', 'seed:vocabulary:medium:3'),
                'request_payload_json' => ['category' => 'vocabulary', 'difficulty' => 'medium', 'count' => 3],
                'response_summary_json' => ['generated' => 3, 'mode' => 'fallback'],
                'status' => 'success',
                'latency_ms' => 42,
                'tokens_used' => 0,
            ]);
        }
    }
}
