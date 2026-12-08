<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\LeaderboardSeasonResource;
use App\Models\LeaderboardSeason;
use App\Services\LeaderboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaderboardController extends Controller
{
    public function __construct(private LeaderboardService $leaderboards) {}

    public function seasons(): JsonResponse
    {
        $this->leaderboards->ensureActiveWeeklySeason();

        $seasons = LeaderboardSeason::orderByDesc('is_active')
            ->orderByDesc('starts_at')
            ->get();

        return response()->json([
            'seasons' => LeaderboardSeasonResource::collection($seasons),
        ]);
    }

    public function index(Request $request, ?LeaderboardSeason $season = null): JsonResponse
    {
        $period = (string) $request->query('period', 'weekly');
        if (! in_array($period, ['weekly', 'monthly', 'all_time'], true)) {
            $period = 'weekly';
        }

        $scope = (string) $request->query('scope', 'global');
        if (! in_array($scope, ['global', 'friends'], true)) {
            $scope = 'global';
        }

        $tierSlug = $request->query('tier');

        $payload = $this->leaderboards->getLeaderboard(
            $request->user(),
            $period,
            $scope,
            is_string($tierSlug) && $tierSlug !== '' ? $tierSlug : null,
            $season
        );

        return response()->json([
            'period' => $payload['period'],
            'scope' => $payload['scope'],
            'season' => $payload['season'] ? new LeaderboardSeasonResource($payload['season']) : null,
            'reset_timezone' => $payload['reset_timezone'],
            'next_reset_at' => $payload['next_reset_at'],
            'tie_break_rule' => $payload['tie_break_rule'],
            'entries' => $payload['entries'],
        ]);
    }
}
