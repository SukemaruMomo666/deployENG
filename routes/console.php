<?php

use App\Jobs\CleanupStaleMatchesJob;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new CleanupStaleMatchesJob)->everyFiveMinutes();

// Reset weekly leaderboard every Sunday at 00:00 in configured leaderboard timezone
Schedule::command('arena:rotate-season')
    ->weeklyOn(0, '00:00')
    ->timezone(config('gamification.leaderboard.season_timezone', 'UTC'));
