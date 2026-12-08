<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ArenaMatch;
use App\Services\ArenaMatchService;
use App\Services\GameRuleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArenaController extends Controller
{
    public function __construct(
        private ArenaMatchService $arenaService,
        private GameRuleService $rules,
    ) {}

    public function lobby(Request $request): JsonResponse
    {
        $user = $request->user();

        $openInvites = ArenaMatch::with('player1.tier')
            ->where('status', 'waiting')
            ->where('is_ai_opponent', false)
            ->where('player1_id', '!=', $user->id)
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'invite_code' => $m->invite_code,
                'host_name' => $m->player1?->name ?? 'Challenger',
                'host_tier' => $m->player1?->tier?->name ?? 'Novice',
                'friendly_bet_note' => $m->friendly_bet_note,
            ]);

        $recentMatches = ArenaMatch::with(['player1', 'player2'])
            ->where(function ($q) use ($user) {
                $q->where('player1_id', $user->id)
                    ->orWhere('player2_id', $user->id);
            })
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(fn ($m) => $this->arenaService->buildPublicMatchPayload($m));

        return response()->json([
            'rules' => $this->rules->all(),
            'open_invites' => $openInvites,
            'recent_matches' => $recentMatches,
        ]);
    }

    public function matchmake(Request $request): JsonResponse
    {
        $data = $request->validate([
            'mode' => ['nullable', 'in:auto,private,ai'],
            'friendly_bet_note' => ['nullable', 'string', 'max:180'],
        ]);

        $match = $this->arenaService->createOrMatchmake(
            $request->user(),
            $data['mode'] ?? 'auto',
            $data['friendly_bet_note'] ?? null
        );

        return response()->json([
            'match' => $this->arenaService->buildPublicMatchPayload($match),
        ], 201);
    }

    public function joinByCode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'invite_code' => ['required', 'string', 'min:4', 'max:16'],
        ]);

        $match = $this->arenaService->joinByCode($request->user(), $data['invite_code']);

        return response()->json([
            'match' => $this->arenaService->buildPublicMatchPayload($match),
        ]);
    }

    public function show(Request $request, ArenaMatch $match): JsonResponse
    {
        $user = $request->user();
        if ($match->player1_id !== $user->id && $match->player2_id !== $user->id) {
            abort(403, 'Not authorized to view this match.');
        }

        return response()->json([
            'match' => $this->arenaService->buildPublicMatchPayload($match),
        ]);
    }

    public function submitRound(Request $request, ArenaMatch $match): JsonResponse
    {
        $data = $request->validate([
            'round_number' => ['required', 'integer', 'min:1'],
            'answer' => ['nullable'],
            'timed_out' => ['nullable', 'boolean'],
            'time_ms' => ['nullable', 'integer', 'min:0', 'max:120000'],
        ]);

        $result = $this->arenaService->submitRoundAnswer(
            $match,
            $request->user(),
            (int) $data['round_number'],
            $data['answer'] ?? null,
            (bool) ($data['timed_out'] ?? false),
            (int) ($data['time_ms'] ?? 0)
        );

        return response()->json([
            'evaluation' => $result['evaluation'],
            'round_resolved' => $result['round_resolved'],
            'match' => $this->arenaService->buildPublicMatchPayload($result['match']),
        ]);
    }

    public function heartbeat(Request $request, ArenaMatch $match): JsonResponse
    {
        $user = $request->user();
        if ($match->player1_id === $user->id) {
            $match->update(['last_heartbeat_p1' => now()]);
        } elseif ($match->player2_id === $user->id) {
            $match->update(['last_heartbeat_p2' => now()]);
        } else {
            abort(403);
        }

        return response()->json([
            'status' => $match->status,
            'match' => $this->arenaService->buildPublicMatchPayload($match->fresh()),
        ]);
    }

    public function rematch(Request $request, ArenaMatch $match): JsonResponse
    {
        $newMatch = $this->arenaService->createRematch($match, $request->user());

        return response()->json([
            'match' => $this->arenaService->buildPublicMatchPayload($newMatch),
        ], 201);
    }
}
