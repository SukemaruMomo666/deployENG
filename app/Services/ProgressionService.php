<?php

namespace App\Services;

use App\Models\Achievement;
use App\Models\Collectible;
use App\Models\LearningAttempt;
use App\Models\Quest;
use App\Models\Season;
use App\Models\SeasonRanking;
use App\Models\Tier;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\UserCollectible;
use App\Models\UserQuest;
use App\Models\UserStatistic;
use Carbon\Carbon;

class ProgressionService
{
    public function __construct(
        private ?XpLedgerService $ledger = null,
        private ?StreakService $streaks = null,
    ) {}

    public function awardXp(
        User $user,
        int $xpDelta,
        string $activityType,
        string $activityTitle,
        int $gemsDelta = 0,
        array $metadata = [],
        ?string $idempotencyKey = null
    ): array {
        $ledger = $this->ledger ?? app(XpLedgerService::class);
        $key = $idempotencyKey ?: "{$activityType}:user:{$user->id}:".uniqid('', true);
        $result = $ledger->grant(
            $user,
            $key,
            $xpDelta,
            $activityType,
            isset($metadata['source_id']) ? (int) $metadata['source_id'] : null,
            $activityTitle,
            $gemsDelta,
            $metadata
        );

        $unlocked = [];
        $freshUser = $result['user'] ?? $user->fresh('tier');
        $this->evaluateMilestones($freshUser, $unlocked);

        return [
            'duplicate' => $result['duplicate'] ?? false,
            'xp_awarded' => $result['xp_awarded'],
            'total_xp' => $result['total_xp'],
            'level' => $result['level'],
            'tier' => $result['tier'] ?? null,
            'tier_promoted' => $result['tier_promoted'],
            'daily_streak' => $result['daily_streak'],
            'unlocked' => $unlocked,
        ];
    }

    public function resolveTierForXp(int $xp): ?Tier
    {
        return Tier::where('min_xp', '<=', $xp)
            ->orderByDesc('min_xp')
            ->first() ?? Tier::orderBy('sort_order')->first();
    }

    public function recordArenaOutcome(User $user, bool $won): void
    {
        $season = Season::where('is_active', true)->latest('id')->first();
        if ($season) {
            $ranking = SeasonRanking::firstOrCreate(
                ['season_id' => $season->id, 'user_id' => $user->id],
                ['season_xp' => 0, 'wins' => 0, 'losses' => 0]
            );
            $ranking->increment($won ? 'wins' : 'losses');
        }

        $this->incrementQuestProgress($user, 'arena_match', 1);
        if ($won) {
            $this->incrementQuestProgress($user, 'arena_win', 1);
            $dummy = [];
            $this->unlockAchievement($user, 'arena_victor', $dummy);
            $this->unlockCollectible($user, 'sky_compass', $dummy);
        }
    }

    public function incrementQuestProgress(User $user, string $questType, int $amount = 1): void
    {
        $streaks = $this->streaks ?? app(StreakService::class);
        $localNow = $streaks->localNow($user);
        $todayDate = $localNow->toDateString();
        $weekDate = $localNow->copy()->startOfWeek(Carbon::SUNDAY)->toDateString();

        $quests = Quest::where('type', $questType)->get();

        foreach ($quests as $quest) {
            $isWeekly = ($quest->period ?? 'daily') === 'weekly' || ! $quest->is_daily;
            $periodDate = $isWeekly ? $weekDate : $todayDate;
            $periodKey = $isWeekly
                ? 'weekly:'.$localNow->copy()->startOfWeek(Carbon::SUNDAY)->format('Y-m-d')
                : 'daily:'.$todayDate;

            $uq = UserQuest::where('user_id', $user->id)
                ->where('quest_id', $quest->id)
                ->whereDate('quest_date', $periodDate)
                ->first();

            if (! $uq) {
                $uq = UserQuest::create([
                    'user_id' => $user->id,
                    'quest_id' => $quest->id,
                    'quest_date' => $periodDate,
                    'period_key' => $periodKey,
                    'progress' => 0,
                    'completed' => false,
                ]);
            }

            if (! $uq->completed) {
                $uq->progress = min($quest->target_count, $uq->progress + $amount);
                if ($uq->progress >= $quest->target_count) {
                    $uq->completed = true;
                }
                $uq->save();
            }
        }
    }

    public function ensureQuestsForUser(User $user): array
    {
        $streaks = $this->streaks ?? app(StreakService::class);
        $localNow = $streaks->localNow($user);
        $todayDate = $localNow->toDateString();
        $weekDate = $localNow->copy()->startOfWeek(Carbon::SUNDAY)->toDateString();

        $quests = Quest::orderByDesc('is_daily')->orderBy('id')->get();

        return $quests->map(function (Quest $quest) use ($user, $localNow, $todayDate, $weekDate) {
            $isWeekly = ($quest->period ?? 'daily') === 'weekly' || ! $quest->is_daily;
            $periodDate = $isWeekly ? $weekDate : $todayDate;
            $periodKey = $isWeekly
                ? 'weekly:'.$localNow->copy()->startOfWeek(Carbon::SUNDAY)->format('Y-m-d')
                : 'daily:'.$todayDate;

            $uq = UserQuest::where('user_id', $user->id)
                ->where('quest_id', $quest->id)
                ->whereDate('quest_date', $periodDate)
                ->first();

            if (! $uq) {
                $uq = UserQuest::create([
                    'user_id' => $user->id,
                    'quest_id' => $quest->id,
                    'quest_date' => $periodDate,
                    'period_key' => $periodKey,
                    'progress' => 0,
                    'completed' => false,
                ]);
            }

            $uq->setRelation('quest', $quest);

            return $uq;
        })->values()->all();
    }

    public function ensureDailyQuestsForUser(User $user): array
    {
        return collect($this->ensureQuestsForUser($user))
            ->filter(fn (UserQuest $uq) => (bool) ($uq->quest?->is_daily ?? true))
            ->map(function (UserQuest $uq) {
                $quest = $uq->quest;

                return [
                    'id' => $uq->id,
                    'quest_id' => $quest->id,
                    'code' => $quest->code,
                    'title' => $quest->title,
                    'description' => $quest->description,
                    'type' => $quest->type,
                    'period' => $quest->period ?? 'daily',
                    'progress' => $uq->progress,
                    'target_count' => $quest->target_count,
                    'xp_reward' => $quest->xp_reward,
                    'gems_reward' => $quest->gems_reward,
                    'completed' => $uq->completed,
                    'claimed' => $uq->claimed_at !== null,
                ];
            })->values()->all();
    }

    public function evaluateMilestones(User $user, array &$unlocked): void
    {
        $stat = UserStatistic::where('user_id', $user->id)->first();
        $tierOrder = (int) ($user->tier?->sort_order ?? 1);

        if ($tierOrder >= 2) {
            $this->unlockAchievement($user, 'apprentice_tier', $unlocked);
        }

        if ((int) ($user->daily_streak ?? 0) >= 7) {
            $this->unlockAchievement($user, 'streak_7', $unlocked);
        }

        if ($stat) {
            if ((int) $stat->lessons_completed >= 1) {
                $this->unlockAchievement($user, 'first_lesson', $unlocked);
                $this->unlockCollectible($user, 'meadow_cup', $unlocked);
            }
            if ((int) $stat->matches_won >= 1) {
                $this->unlockAchievement($user, 'arena_victor', $unlocked);
                $this->unlockCollectible($user, 'sky_compass', $unlocked);
            }
            if ((int) $stat->boss_wins >= 1) {
                $this->unlockAchievement($user, 'boss_slayer', $unlocked);
                $this->unlockCollectible($user, 'boss_crown', $unlocked);
            }
            if ((int) $stat->questions_answered >= 100) {
                $this->unlockAchievement($user, 'questions_100', $unlocked);
            }
        }

        $speakingCount = LearningAttempt::where('user_id', $user->id)
            ->whereHas('question', fn ($q) => $q->where('mode', 'speaking'))
            ->count();
        if ($speakingCount >= 3) {
            $this->unlockAchievement($user, 'speaking_milestone', $unlocked);
        }
    }

    public function unlockAchievement(User $user, string $code, array &$unlocked): void
    {
        $achievement = Achievement::where('code', $code)->first();
        if (! $achievement) {
            return;
        }
        $exists = UserAchievement::where('user_id', $user->id)
            ->where('achievement_id', $achievement->id)
            ->exists();
        if (! $exists) {
            UserAchievement::create([
                'user_id' => $user->id,
                'achievement_id' => $achievement->id,
                'unlocked_at' => now(),
            ]);
            $unlocked[] = ['kind' => 'achievement', 'code' => $achievement->code, 'title' => $achievement->title, 'xp_reward' => (int) $achievement->xp_reward];
        }
    }

    public function unlockCollectible(User $user, string $code, array &$unlocked): void
    {
        $collectible = Collectible::where('code', $code)->first();
        if (! $collectible) {
            return;
        }
        $exists = UserCollectible::where('user_id', $user->id)
            ->where('collectible_id', $collectible->id)
            ->exists();
        if (! $exists) {
            UserCollectible::create([
                'user_id' => $user->id,
                'collectible_id' => $collectible->id,
                'unlocked_at' => now(),
            ]);
            $unlocked[] = ['kind' => 'collectible', 'code' => $collectible->code, 'title' => $collectible->name];
        }
    }
}
