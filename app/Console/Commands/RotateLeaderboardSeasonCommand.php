<?php

namespace App\Console\Commands;

use App\Services\LeaderboardService;
use Illuminate\Console\Command;

class RotateLeaderboardSeasonCommand extends Command
{
    protected $signature = 'arena:rotate-season';

    protected $description = 'Archive finished weekly leaderboard season and open the next Sunday-to-Sunday season.';

    public function handle(LeaderboardService $leaderboards): int
    {
        $res = $leaderboards->rotateWeeklySeason();
        $this->info("Archived season ID: " . ($res['archived_season_id'] ?? 'none') . " | Active season: {$res['new_season']->slug}");

        return self::SUCCESS;
    }
}
