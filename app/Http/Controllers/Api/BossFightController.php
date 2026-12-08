<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BossScenario;
use App\Models\BossSession;
use App\Services\BossRoleplayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BossFightController extends Controller
{
    public function __construct(private BossRoleplayService $bossService) {}

    public function scenarios(): JsonResponse
    {
        return response()->json([
            'scenarios' => BossScenario::where('is_active', true)->orderBy('id')->get(),
        ]);
    }

    public function start(Request $request): JsonResponse
    {
        $data = $request->validate([
            'scenario_slug' => ['required', 'string', 'exists:boss_scenarios,slug'],
        ]);

        $scenario = BossScenario::where('slug', $data['scenario_slug'])->firstOrFail();
        $session = $this->bossService->startSession($request->user(), $scenario);

        return response()->json([
            'session' => $session->load('scenario'),
        ], 201);
    }

    public function show(Request $request, BossSession $session): JsonResponse
    {
        if ($session->user_id !== $request->user()->id) {
            abort(403);
        }

        return response()->json([
            'session' => $session->load('scenario'),
        ]);
    }

    public function sendTurn(Request $request, BossSession $session): JsonResponse
    {
        if ($session->user_id !== $request->user()->id) {
            abort(403);
        }

        $data = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:500'],
        ]);

        $result = $this->bossService->processTurn($session, $data['message']);

        return response()->json($result);
    }
}
