<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\CompleteBossSessionRequest;
use App\Http\Requests\V1\SendBossMessageRequest;
use App\Http\Requests\V1\StartBossSessionRequest;
use App\Http\Resources\V1\BossScenarioResource;
use App\Http\Resources\V1\BossSessionResource;
use App\Models\BossScenario;
use App\Models\BossSession;
use App\Services\BossRoleplayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BossController extends Controller
{
    public function __construct(private BossRoleplayService $bossService) {}

    public function scenarios(): JsonResponse
    {
        $scenarios = BossScenario::where('is_active', true)->orderBy('id')->get();

        return response()->json([
            'scenarios' => BossScenarioResource::collection($scenarios),
        ]);
    }

    public function sessions(Request $request): JsonResponse
    {
        $sessions = BossSession::with('scenario')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->limit(15)
            ->get();

        return response()->json([
            'sessions' => BossSessionResource::collection($sessions),
        ]);
    }

    public function startSession(StartBossSessionRequest $request): JsonResponse
    {
        $slug = $request->validated('scenario_slug');
        $scenario = BossScenario::where('slug', $slug)->firstOrFail();

        $session = $this->bossService->startSession($request->user(), $scenario);
        $session->load(['scenario', 'messages']);

        return response()->json([
            'session' => new BossSessionResource($session),
        ], 201);
    }

    public function showSession(BossSession $session): JsonResponse
    {
        Gate::authorize('view', $session);
        $session->load(['scenario', 'messages']);

        return response()->json([
            'session' => new BossSessionResource($session),
        ]);
    }

    public function sendMessage(SendBossMessageRequest $request, BossSession $session): JsonResponse
    {
        Gate::authorize('sendTurn', $session);

        $result = $this->bossService->processTurn($session, $request->validated('message'));
        $updated = $result['session']->load(['scenario', 'messages']);

        return response()->json([
            'source' => $result['source'],
            'coach_tip' => $result['coach_tip'],
            'mistake_explanation' => $result['mistake_explanation'] ?? null,
            'suggested_improvement' => $result['suggested_improvement'] ?? null,
            'boss_mood' => $result['boss_mood'] ?? 'encouraging',
            'session' => new BossSessionResource($updated),
            'progression' => $result['progression'],
        ]);
    }

    public function completeSession(CompleteBossSessionRequest $request, BossSession $session): JsonResponse
    {
        Gate::authorize('sendTurn', $session);

        $result = $this->bossService->completeSession(
            $session,
            (bool) ($request->validated('timed_out') ?? false)
        );

        return response()->json([
            'session' => new BossSessionResource($result['session']),
            'progression' => $result['progression'],
        ]);
    }
}
