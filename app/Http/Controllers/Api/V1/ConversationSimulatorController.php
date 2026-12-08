<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ConversationScenario;
use App\Models\ConversationSession;
use App\Services\ConversationSimulatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConversationSimulatorController extends Controller
{
    public function __construct(private ConversationSimulatorService $simulator) {}

    public function scenarios(Request $request): JsonResponse
    {
        $scenarios = ConversationScenario::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $recent = ConversationSession::with('scenario:id,slug,title_id,title_en')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->limit(10)
            ->get();

        return response()->json([
            'scenarios' => $scenarios,
            'recent_sessions' => $recent,
        ]);
    }

    public function startSession(Request $request): JsonResponse
    {
        $data = $request->validate([
            'scenario_slug' => ['required', 'string', 'exists:conversation_scenarios,slug'],
            'difficulty' => ['nullable', 'in:beginner,intermediate,advanced'],
            'variety' => ['nullable', 'in:us,uk'],
            'style' => ['nullable', 'in:formal,casual'],
        ]);

        $scenario = ConversationScenario::where('slug', $data['scenario_slug'])->firstOrFail();
        $session = $this->simulator->startSession(
            user: $request->user(),
            scenario: $scenario,
            difficulty: $data['difficulty'] ?? 'intermediate',
            variety: $data['variety'] ?? 'us',
            style: $data['style'] ?? 'casual'
        );

        return response()->json([
            'session' => $session->load('scenario'),
        ], 201);
    }

    public function showSession(Request $request, ConversationSession $session): JsonResponse
    {
        if ($session->user_id !== $request->user()->id) {
            abort(403, 'Forbidden');
        }

        return response()->json([
            'session' => $session->load('scenario'),
        ]);
    }

    public function sendMessage(Request $request, ConversationSession $session): JsonResponse
    {
        if ($session->user_id !== $request->user()->id) {
            abort(403, 'Forbidden');
        }
        if ($session->status !== 'active') {
            return response()->json(['message' => 'Sesi percakapan sudah selesai.'], 422);
        }

        $data = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:600'],
        ]);

        return response()->json(
            $this->simulator->sendMessage($session, $data['message'])
        );
    }

    public function completeSession(Request $request, ConversationSession $session): JsonResponse
    {
        if ($session->user_id !== $request->user()->id) {
            abort(403, 'Forbidden');
        }

        return response()->json(
            $this->simulator->completeSession($session)
        );
    }
}
