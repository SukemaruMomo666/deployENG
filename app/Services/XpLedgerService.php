<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\LeaderboardEntry;
use App\Models\LeaderboardSeason;
use App\Models\Season;
use App\Models\SeasonRanking;
use App\Models\Tier;
use App\Models\User;
use App\Models\UserPreference;
use App\Models\UserProfile;
use App\Models\UserStatistic;
use App\Models\UserTier;
use App\Models\XpTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class XpLedgerService
{
    public function __construct(private ?StreakService $streaks = null) {}

    public function ensureUserDomainRecords(User $user): void
    {
        $baseSlug = Str::slug($user->name ?: 'scholar');

        UserProfile::firstOrCreate(
            ['user_id' => $user->id],
            [
                'username' => "{$baseSlug}-{$user->id}",
                'display_name' => $user->name,
                'avatar_url' => $user->avatar_url,
                'avatar_disk' => 'public',
                'country_code' => 'ID',
                'english_level' => 'beginner',
                'cefr_level' => 'A2',
                'native_language' => 'Bahasa Indonesia',
                'daily_goal_minutes' => 15,
            ]
        );

        UserStatistic::firstOrCreate(
            ['user_id' => $user->id],
            [
                'total_xp' => $user->xp ?? 0,
                'current_level' => $user->level ?? 1,
            ]
        );

        UserPreference::firstOrCreate(
            ['user_id' => $user->id],
            [
                'preferred_difficulty' => $user->preferred_difficulty ?? 'medium',
                'sound_enabled' => true,
                'daily_reminders' => true,
                'match_alerts' => true,
                'reduced_motion' => false,
                'locale' => 'id',
                'ui_language' => 'id',
                'english_variety' => 'both',
                'show_translations_default' => true,
                'immersion_mode' => false,
                'timezone' => config('gamification.streaks.default_timezone', 'Asia/Jakarta'),
            ]
        );

        $tierId = $user->current_tier_id ?? $this->resolveTierForXp((int) ($user->xp ?? 0))?->id;
        if ($tierId && ! UserTier::where('user_id', $user->id)->where('is_current', true)->exists()) {
            UserTier::create([
                'user_id' => $user->id,
                'tier_id' => $tierId,
                'achieved_at' => now(),
                'xp_at_achievement' => (int) ($user->xp ?? 0),
                'is_current' => true,
            ]);
        }
    }

    public function grant(
        User $user,
        string $idempotencyKey,
        int $xpDelta,
        string $sourceType,
        ?int $sourceId,
        string $description,
        int $gemsDelta = 0,
        array $metadata = []
    ): array {
        $streaks = $this->streaks ?? app(StreakService::class);
        $levelStep = max(50, (int) config('gamification.xp.level_step', 150));

        return DB::transaction(function () use (
            $user,
            $idempotencyKey,
            $xpDelta,
            $sourceType,
            $sourceId,
            $description,
            $gemsDelta,
            $metadata,
            $streaks,
            $levelStep
        ) {
            /** @var User $lockedUser */
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            $existingTx = XpTransaction::where('idempotency_key', $idempotencyKey)->first();
            if ($existingTx) {
                return [
                    'duplicate' => true,
                    'xp_awarded' => 0,
                    'total_xp' => $lockedUser->xp,
                    'level' => $lockedUser->level,
                    'tier' => $lockedUser->tier,
                    'tier_promoted' => false,
                    'daily_streak' => $lockedUser->daily_streak,
                    'transaction' => $existingTx,
                    'user' => $lockedUser->fresh('tier'),
                ];
            }

            $this->ensureUserDomainRecords($lockedUser);

            // Timezone-aware daily streak & DailyStreak persistence
            $streakInfo = $streaks->recordActivity($lockedUser, $xpDelta);

            $oldTierId = $lockedUser->current_tier_id;
            $lockedUser->xp = max(0, (int) $lockedUser->xp + $xpDelta);
            $lockedUser->gems = max(0, (int) $lockedUser->gems + $gemsDelta);
            $lockedUser->level = (int) floor($lockedUser->xp / $levelStep) + 1;

            $newTier = $this->resolveTierForXp($lockedUser->xp);
            if ($newTier) {
                $lockedUser->current_tier_id = $newTier->id;
            }
            $lockedUser->save();

            $tx = XpTransaction::create([
                'user_id' => $lockedUser->id,
                'idempotency_key' => $idempotencyKey,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'xp_delta' => $xpDelta,
                'gems_delta' => $gemsDelta,
                'balance_after_xp' => $lockedUser->xp,
                'description' => Str::limit($description, 200, ''),
                'metadata_json' => $metadata,
            ]);

            $stat = UserStatistic::where('user_id', $lockedUser->id)->lockForUpdate()->first();
            if ($stat) {
                $stat->total_xp = $lockedUser->xp;
                $stat->current_level = $lockedUser->level;
                $stat->last_studied_at = now();
                $stat->save();
            }

            $tierPromoted = $oldTierId !== $lockedUser->current_tier_id && $newTier !== null;
            if ($tierPromoted) {
                UserTier::where('user_id', $lockedUser->id)
                    ->where('is_current', true)
                    ->update(['is_current' => false]);

                UserTier::create([
                    'user_id' => $lockedUser->id,
                    'tier_id' => $newTier->id,
                    'achieved_at' => now(),
                    'xp_at_achievement' => $lockedUser->xp,
                    'is_current' => true,
                ]);
            }

            // Sync normalized LeaderboardEntry and legacy SeasonRanking
            $lbSeason = LeaderboardSeason::where('is_active', true)->latest('id')->first();
            if ($lbSeason) {
                $entry = LeaderboardEntry::firstOrCreate(
                    ['leaderboard_season_id' => $lbSeason->id, 'user_id' => $lockedUser->id],
                    ['tier_id' => $lockedUser->current_tier_id, 'season_xp' => 0]
                );
                $entry->increment('season_xp', max(0, $xpDelta));
                $entry->update(['tier_id' => $lockedUser->current_tier_id]);
            }

            $season = Season::where('is_active', true)->latest('id')->first();
            if ($season) {
                $ranking = SeasonRanking::firstOrCreate(
                    ['season_id' => $season->id, 'user_id' => $lockedUser->id],
                    ['season_xp' => 0, 'wins' => 0, 'losses' => 0]
                );
                $ranking->increment('season_xp', max(0, $xpDelta));
            }

            ActivityLog::create([
                'user_id' => $lockedUser->id,
                'type' => $sourceType,
                'title' => Str::limit($description, 160, ''),
                'xp_delta' => $xpDelta,
                'metadata_json' => $metadata,
            ]);

            return [
                'duplicate' => false,
                'xp_awarded' => $xpDelta,
                'total_xp' => $lockedUser->xp,
                'level' => $lockedUser->level,
                'tier' => $newTier,
                'tier_promoted' => $tierPromoted,
                'daily_streak' => $streakInfo['daily_streak'],
                'transaction' => $tx,
                'user' => $lockedUser->fresh('tier'),
            ];
        });
    }

    public function resolveTierForXp(int $xp): ?Tier
    {
        return Tier::where('min_xp', '<=', $xp)
            ->orderByDesc('min_xp')
            ->first() ?? Tier::orderBy('sort_order')->first();
    }
}
