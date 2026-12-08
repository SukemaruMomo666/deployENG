<?php

namespace App\Services;

use App\Models\LeaderboardEntry;
use App\Models\LeaderboardSeason;
use App\Models\User;
use App\Models\UserFriendship;
use App\Models\XpTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LeaderboardService
{
    public function seasonTimezone(): string
    {
        return (string) config('gamification.leaderboard.season_timezone', 'UTC');
    }

    public function ensureActiveWeeklySeason(?Carbon $now = null): LeaderboardSeason
    {
        $tz = $this->seasonTimezone();
        $clock = ($now ? $now->copy() : now())->setTimezone($tz);

        $active = LeaderboardSeason::where('is_active', true)->latest('id')->first();
        if ($active && $active->ends_at && $active->ends_at->greaterThan($clock)) {
            return $active;
        }

        if ($active && $active->ends_at && $active->ends_at->lessThanOrEqualTo($clock)) {
            return $this->rotateWeeklySeason($clock)['new_season'];
        }

        $weekStart = $clock->copy()->startOfWeek(Carbon::SUNDAY);
        $weekEnd = $weekStart->copy()->addWeek();

        return LeaderboardSeason::create([
            'slug' => 'weekly-'.$weekStart->format('Y-m-d'),
            'name' => 'Weekly Arena • '.$weekStart->format('M j'),
            'period_type' => 'weekly',
            'starts_at' => $weekStart,
            'ends_at' => $weekEnd,
            'timezone' => $tz,
            'is_active' => true,
        ]);
    }

    public function rotateWeeklySeason(?Carbon $now = null): array
    {
        $tz = $this->seasonTimezone();
        $clock = ($now ? $now->copy() : now())->setTimezone($tz);

        return DB::transaction(function () use ($tz, $clock) {
            $current = LeaderboardSeason::where('is_active', true)
                ->lockForUpdate()
                ->latest('id')
                ->first();

            $archivedId = null;
            if ($current) {
                // Persist deterministic final ranks before archiving; never delete rows
                $ranked = LeaderboardEntry::with('user.statistic')
                    ->where('leaderboard_season_id', $current->id)
                    ->get()
                    ->sort($this->entryComparator())
                    ->values();

                foreach ($ranked as $idx => $entry) {
                    $entry->update(['rank_position' => $idx + 1]);
                }

                $current->update([
                    'is_active' => false,
                    'archived_at' => $clock,
                ]);
                $archivedId = $current->id;
            }

            $weekStart = $clock->copy()->startOfWeek(Carbon::SUNDAY);
            $weekEnd = $weekStart->copy()->addWeek();
            $slugBase = 'weekly-'.$weekStart->format('Y-m-d');
            $slug = LeaderboardSeason::where('slug', $slugBase)->exists()
                ? $slugBase.'-'.($current ? $current->id + 1 : 1)
                : $slugBase;

            $newSeason = LeaderboardSeason::create([
                'slug' => $slug,
                'name' => 'Weekly Arena • '.$weekStart->format('M j'),
                'period_type' => 'weekly',
                'starts_at' => $weekStart,
                'ends_at' => $weekEnd,
                'timezone' => $tz,
                'is_active' => true,
                'archived_at' => null,
            ]);

            return [
                'archived_season_id' => $archivedId,
                'new_season' => $newSeason,
            ];
        });
    }

    public function getLeaderboard(
        User $viewer,
        string $period = 'weekly',
        string $scope = 'global',
        ?string $tierSlug = null,
        ?LeaderboardSeason $requestedSeason = null
    ): array {
        $tz = $this->seasonTimezone();
        $clock = now($tz);
        $friendIds = null;

        if ($scope === 'friends') {
            $friendIds = UserFriendship::where('user_id', $viewer->id)
                ->where('status', 'accepted')
                ->pluck('friend_id')
                ->push($viewer->id)
                ->unique()
                ->values()
                ->all();
        }

        $targetSeason = $requestedSeason ?? $this->ensureActiveWeeklySeason($clock);

        if ($period === 'weekly' || $requestedSeason !== null) {
            $entries = LeaderboardEntry::with(['user.profile', 'user.statistic', 'tier'])
                ->where('leaderboard_season_id', $targetSeason->id)
                ->when($friendIds !== null, fn ($q) => $q->whereIn('user_id', $friendIds))
                ->when($tierSlug, fn ($q) => $q->whereHas('tier', fn ($t) => $t->where('slug', $tierSlug)))
                ->get()
                ->sort($this->entryComparator())
                ->values()
                ->take(100);

            $formatted = $entries->map(function (LeaderboardEntry $entry, int $idx) use ($viewer) {
                $u = $entry->user;

                return [
                    'rank' => $idx + 1,
                    'user_id' => $entry->user_id,
                    'name' => $u?->profile?->display_name ?? $u?->name ?? 'Learner',
                    'avatar_url' => $u?->profile?->avatar_url ?? $u?->avatar_url,
                    'tier' => $entry->tier?->name ?? 'Novice',
                    'tier_slug' => $entry->tier?->slug ?? 'novice',
                    'xp' => (int) $entry->season_xp,
                    'season_xp' => (int) $entry->season_xp,
                    'wins' => (int) $entry->wins,
                    'losses' => (int) $entry->losses,
                    'daily_streak' => (int) ($u?->daily_streak ?? 0),
                    'is_me' => $entry->user_id === $viewer->id,
                ];
            })->all();

            return [
                'period' => $requestedSeason && ! $requestedSeason->is_active ? 'archived' : 'weekly',
                'scope' => $scope,
                'season' => $targetSeason,
                'reset_timezone' => $tz,
                'next_reset_at' => $targetSeason->ends_at?->toIso8601String(),
                'tie_break_rule' => 'xp DESC, wins DESC, daily_streak DESC, achieved_at ASC, user_id ASC',
                'entries' => $formatted,
            ];
        }

        // Monthly (rolling current calendar month in configured timezone) or All-Time
        $users = User::with(['tier', 'profile', 'statistic'])
            ->where('is_banned', false)
            ->when($friendIds !== null, fn ($q) => $q->whereIn('id', $friendIds))
            ->when($tierSlug, fn ($q) => $q->whereHas('tier', fn ($t) => $t->where('slug', $tierSlug)))
            ->get();

        $monthlyMap = collect();
        if ($period === 'monthly') {
            $monthStart = $clock->copy()->startOfMonth()->utc();
            $monthlyMap = XpTransaction::where('created_at', '>=', $monthStart)
                ->selectRaw('user_id, SUM(xp_delta) as month_xp, MAX(created_at) as last_tx_at')
                ->groupBy('user_id')
                ->get()
                ->keyBy('user_id');
        }

        $rows = $users->map(function (User $u) use ($period, $monthlyMap) {
            $txRow = $monthlyMap->get($u->id);
            $xp = $period === 'monthly'
                ? (int) ($txRow?->month_xp ?? 0)
                : (int) ($u->xp ?? 0);

            return [
                'user' => $u,
                'xp' => $xp,
                'wins' => (int) ($u->statistic?->matches_won ?? 0),
                'losses' => (int) ($u->statistic?->matches_lost ?? 0),
                'daily_streak' => (int) ($u->daily_streak ?? 0),
                'tie_ts' => $txRow?->last_tx_at
                    ? Carbon::parse($txRow->last_tx_at)->timestamp
                    : ($u->created_at?->timestamp ?? 0),
            ];
        })
            ->sort(function (array $a, array $b) {
                return ($b['xp'] <=> $a['xp'])
                    ?: ($b['wins'] <=> $a['wins'])
                    ?: ($b['daily_streak'] <=> $a['daily_streak'])
                    ?: ($a['tie_ts'] <=> $b['tie_ts'])
                    ?: ($a['user']->id <=> $b['user']->id);
            })
            ->values()
            ->take(100);

        $formatted = $rows->map(function (array $row, int $idx) use ($viewer) {
            /** @var User $u */
            $u = $row['user'];

            return [
                'rank' => $idx + 1,
                'user_id' => $u->id,
                'name' => $u->profile?->display_name ?? $u->name,
                'avatar_url' => $u->profile?->avatar_url ?? $u->avatar_url,
                'tier' => $u->tier?->name ?? 'Novice',
                'tier_slug' => $u->tier?->slug ?? 'novice',
                'xp' => $row['xp'],
                'season_xp' => $row['xp'],
                'wins' => $row['wins'],
                'losses' => $row['losses'],
                'daily_streak' => $row['daily_streak'],
                'is_me' => $u->id === $viewer->id,
            ];
        })->all();

        return [
            'period' => $period,
            'scope' => $scope,
            'season' => $targetSeason,
            'reset_timezone' => $tz,
            'next_reset_at' => $period === 'monthly'
                ? $clock->copy()->addMonth()->startOfMonth()->toIso8601String()
                : null,
            'tie_break_rule' => 'xp DESC, wins DESC, daily_streak DESC, achieved_at ASC, user_id ASC',
            'entries' => $formatted,
        ];
    }

    private function entryComparator(): callable
    {
        return function (LeaderboardEntry $a, LeaderboardEntry $b): int {
            $aStreak = (int) ($a->user?->daily_streak ?? 0);
            $bStreak = (int) ($b->user?->daily_streak ?? 0);
            $aUpdated = $a->updated_at?->timestamp ?? 0;
            $bUpdated = $b->updated_at?->timestamp ?? 0;

            return ($b->season_xp <=> $a->season_xp)
                ?: ($b->wins <=> $a->wins)
                ?: ($bStreak <=> $aStreak)
                ?: ($aUpdated <=> $bUpdated)
                ?: ($a->user_id <=> $b->user_id);
        };
    }
}
