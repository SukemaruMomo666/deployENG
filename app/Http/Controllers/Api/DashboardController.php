<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Season;
use App\Models\SeasonRanking;
use App\Models\Tier;
use App\Services\ProgressionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private ProgressionService $progression) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user()->load('tier');
        $tiers = Tier::orderBy('sort_order')->get();
        $currentTier = $user->tier ?? $this->progression->resolveTierForXp($user->xp);
        $nextTier = $tiers->firstWhere('sort_order', ($currentTier?->sort_order ?? 1) + 1);

        $quests = $this->progression->ensureDailyQuestsForUser($user);
        $activities = ActivityLog::where('user_id', $user->id)
            ->latest('id')
            ->limit(6)
            ->get(['id', 'type', 'title', 'xp_delta', 'created_at']);

        $season = Season::where('is_active', true)->latest('id')->first();
        $topRankings = $season
            ? SeasonRanking::with('user.tier')
                ->where('season_id', $season->id)
                ->orderByDesc('season_xp')
                ->limit(5)
                ->get()
                ->map(fn ($r, $idx) => [
                    'rank' => $idx + 1,
                    'user_id' => $r->user_id,
                    'name' => $r->user?->name ?? 'Learner',
                    'tier' => $r->user?->tier?->name ?? 'Novice',
                    'season_xp' => $r->season_xp,
                    'wins' => $r->wins,
                    'is_me' => $r->user_id === $user->id,
                ])
            : collect();

        return response()->json([
            'current_tier' => $currentTier,
            'next_tier' => $nextTier,
            'tiers' => $tiers,
            'quests' => $quests,
            'recent_activity' => $activities,
            'season' => $season ? [
                'id' => $season->id,
                'name' => $season->name,
                'week_number' => $season->week_number,
                'ends_at' => $season->ends_at?->toIso8601String(),
            ] : null,
            'leaderboard_preview' => $topRankings,
        ]);
    }
}
