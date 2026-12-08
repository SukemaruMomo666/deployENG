<?php

namespace App\Services;

use App\Models\DailyStreak;
use App\Models\User;
use App\Models\UserPreference;
use Carbon\Carbon;
use DateTimeZone;
use Illuminate\Support\Facades\DB;

class StreakService
{
    public function resolveTimezone(User $user): string
    {
        $tz = $user->preference?->timezone
            ?? UserPreference::where('user_id', $user->id)->value('timezone')
            ?? config('gamification.streaks.default_timezone', 'UTC');

        if (! is_string($tz) || ! in_array($tz, DateTimeZone::listIdentifiers(), true)) {
            return (string) config('gamification.streaks.default_timezone', 'UTC');
        }

        return $tz;
    }

    public function localNow(User $user, ?Carbon $at = null): Carbon
    {
        $tz = $this->resolveTimezone($user);

        return ($at ? $at->copy() : now())->setTimezone($tz);
    }

    public function recordActivity(User $user, int $xpDelta, ?Carbon $at = null): array
    {
        $tz = $this->resolveTimezone($user);
        $localNow = $this->localNow($user, $at);
        $today = $localNow->toDateString();
        $yesterday = $localNow->copy()->subDay()->toDateString();
        $twoDaysAgo = $localNow->copy()->subDays(2)->toDateString();
        $graceHours = (int) config('gamification.streaks.grace_hours', 4);
        $minXp = (int) config('gamification.streaks.daily_min_xp', 10);

        $todayRow = DailyStreak::where('user_id', $user->id)
            ->whereDate('activity_date', $today)
            ->first();

        $accumulatedToday = ($todayRow ? (int) $todayRow->xp_earned : 0) + max(0, $xpDelta);
        $qualifiesToday = $accumulatedToday >= $minXp || $xpDelta > 0;

        if ($qualifiesToday) {
            if ($user->last_activity_date) {
                $last = $user->last_activity_date->toDateString();
                if ($last === $today) {
                    $user->daily_streak = max(1, (int) $user->daily_streak);
                } elseif ($last === $yesterday) {
                    $user->daily_streak = (int) $user->daily_streak + 1;
                } elseif ($last === $twoDaysAgo && $localNow->hour < $graceHours) {
                    // Midnight grace period avoids harsh resets shortly after midnight
                    $user->daily_streak = (int) $user->daily_streak + 1;
                } else {
                    $user->daily_streak = 1;
                }
            } else {
                $user->daily_streak = max(1, (int) $user->daily_streak);
            }

            $user->longest_streak = max((int) $user->longest_streak, (int) $user->daily_streak);
            $user->last_activity_date = $today;
            $user->save();
        }

        if (! $todayRow) {
            $todayRow = DailyStreak::create([
                'user_id' => $user->id,
                'activity_date' => $today,
                'xp_earned' => 0,
                'sessions_completed' => 0,
                'streak_count' => (int) $user->daily_streak,
                'timezone' => $tz,
                'recovered' => false,
            ]);
        }

        $todayRow->xp_earned += max(0, $xpDelta);
        $todayRow->sessions_completed += 1;
        $todayRow->streak_count = (int) $user->daily_streak;
        $todayRow->timezone = $tz;
        $todayRow->save();

        return [
            'daily_streak' => (int) $user->daily_streak,
            'longest_streak' => (int) $user->longest_streak,
            'timezone' => $tz,
            'today_xp' => (int) $todayRow->xp_earned,
        ];
    }

    public function recoverStreak(User $user, ?Carbon $at = null): array
    {
        return DB::transaction(function () use ($user, $at) {
            /** @var User $locked */
            $locked = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            if ((int) ($locked->streak_freezes ?? 0) <= 0) {
                abort(422, 'No streak freezes available for recovery.');
            }

            $tz = $this->resolveTimezone($locked);
            $localNow = $this->localNow($locked, $at);
            $yesterday = $localNow->copy()->subDay()->toDateString();
            $twoDaysAgo = $localNow->copy()->subDays(2)->toDateString();

            $yesterdayExists = DailyStreak::where('user_id', $locked->id)
                ->whereDate('activity_date', $yesterday)
                ->exists();

            if ($yesterdayExists) {
                abort(422, 'Yesterday is already active; no streak recovery needed.');
            }

            $last = $locked->last_activity_date?->toDateString();
            if ($last !== $twoDaysAgo) {
                abort(422, 'Streak recovery is only available when only yesterday was missed.');
            }

            $twoDaysRow = DailyStreak::where('user_id', $locked->id)
                ->whereDate('activity_date', $twoDaysAgo)
                ->first();
            $priorStreak = max(1, (int) ($twoDaysRow?->streak_count ?: $locked->daily_streak ?: 1));

            DailyStreak::create([
                'user_id' => $locked->id,
                'activity_date' => $yesterday,
                'xp_earned' => 0,
                'sessions_completed' => 0,
                'streak_count' => $priorStreak,
                'timezone' => $tz,
                'recovered' => true,
            ]);

            $today = $localNow->toDateString();
            $hasToday = DailyStreak::where('user_id', $locked->id)
                ->whereDate('activity_date', $today)
                ->exists();

            $restored = $hasToday ? $priorStreak + 1 : $priorStreak;
            $locked->streak_freezes = max(0, (int) $locked->streak_freezes - 1);
            $locked->daily_streak = $restored;
            $locked->longest_streak = max((int) $locked->longest_streak, $restored);
            if (! $hasToday) {
                $locked->last_activity_date = $yesterday;
            }
            $locked->last_streak_recovery_at = now();
            $locked->save();

            return [
                'recovered_date' => $yesterday,
                'daily_streak' => (int) $locked->daily_streak,
                'streak_freezes' => (int) $locked->streak_freezes,
                'timezone' => $tz,
            ];
        });
    }

    public function calendar(User $user, int $days = 30, ?Carbon $at = null): array
    {
        $tz = $this->resolveTimezone($user);
        $localNow = $this->localNow($user, $at);
        $today = $localNow->toDateString();
        $yesterday = $localNow->copy()->subDay()->toDateString();
        $twoDaysAgo = $localNow->copy()->subDays(2)->toDateString();
        $startDate = $localNow->copy()->subDays($days - 1)->toDateString();

        $rows = DailyStreak::where('user_id', $user->id)
            ->whereDate('activity_date', '>=', $startDate)
            ->whereDate('activity_date', '<=', $today)
            ->get()
            ->keyBy(fn (DailyStreak $d) => Carbon::parse($d->activity_date)->toDateString());

        $calendarDays = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = $localNow->copy()->subDays($i)->toDateString();
            /** @var DailyStreak|null $row */
            $row = $rows->get($date);
            $calendarDays[] = [
                'date' => $date,
                'label' => $localNow->copy()->subDays($i)->format('M j'),
                'weekday' => $localNow->copy()->subDays($i)->format('D'),
                'active' => $row !== null && (! $row->recovered),
                'recovered' => (bool) ($row?->recovered ?? false),
                'xp_earned' => (int) ($row?->xp_earned ?? 0),
                'sessions_completed' => (int) ($row?->sessions_completed ?? 0),
                'is_today' => $date === $today,
            ];
        }

        $canRecover = ((int) ($user->streak_freezes ?? 2) > 0)
            && ! $rows->has($yesterday)
            && $user->last_activity_date?->toDateString() === $twoDaysAgo;

        return [
            'current_streak' => (int) ($user->daily_streak ?? 0),
            'longest_streak' => (int) ($user->longest_streak ?? 0),
            'streak_freezes' => (int) ($user->streak_freezes ?? 2),
            'timezone' => $tz,
            'completed_today' => $rows->has($today),
            'can_recover' => $canRecover,
            'daily_min_xp' => (int) config('gamification.streaks.daily_min_xp', 10),
            'days' => $calendarDays,
        ];
    }
}
