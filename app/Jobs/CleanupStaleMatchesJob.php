<?php

namespace App\Jobs;

use App\Models\ArenaMatch;
use App\Services\ArenaMatchService;
use App\Services\GameRuleService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CleanupStaleMatchesJob implements ShouldQueue
{
    use Queueable;

    public function handle(GameRuleService $rules, ArenaMatchService $arenaService): void
    {
        $grace = $rules->getInt('arena_disconnect_grace_seconds', 45);
        $cutoff = now()->subSeconds($grace * 3);

        ArenaMatch::where('status', 'active')
            ->where('is_ai_opponent', false)
            ->where('updated_at', '<', $cutoff)
            ->each(function (ArenaMatch $match) use ($arenaService) {
                $arenaService->finalizeMatch($match);
                $match->save();
            });
    }
}
