<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CoupleActivity;
use App\Services\CoupleLearningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CoupleLearningController extends Controller
{
    public function __construct(private CoupleLearningService $coupleService) {}

    public function dashboard(Request $request): JsonResponse
    {
        return response()->json(
            $this->coupleService->buildDashboardPayload($request->user())
        );
    }

    public function create(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'min:2', 'max:80'],
        ]);

        $this->coupleService->createGroup(
            $request->user(),
            (string) ($data['name'] ?? 'Partner Belajar Inggris')
        );

        return response()->json(
            $this->coupleService->buildDashboardPayload($request->user()),
            201
        );
    }

    public function join(Request $request): JsonResponse
    {
        $data = $request->validate([
            'invite_code' => ['required', 'string', 'min:6', 'max:16'],
        ]);

        $this->coupleService->joinByInviteCode($request->user(), $data['invite_code']);

        return response()->json(
            $this->coupleService->buildDashboardPayload($request->user())
        );
    }

    public function leave(Request $request): JsonResponse
    {
        $this->coupleService->leaveGroup($request->user());

        return response()->json(['group' => null, 'message' => 'Berhasil keluar dari grup belajar berdua.']);
    }

    public function createActivity(Request $request): JsonResponse
    {
        $data = $request->validate([
            'activity_type' => ['required', 'in:daily_quest,vocab_duel,grammar_battle,conversation_challenge,speaking_together'],
        ]);

        $activity = $this->coupleService->createActivity($request->user(), $data['activity_type']);

        return response()->json([
            'activity' => $activity,
            'dashboard' => $this->coupleService->buildDashboardPayload($request->user()),
        ], 201);
    }

    public function submitActivity(Request $request, CoupleActivity $activity): JsonResponse
    {
        $data = $request->validate([
            'answer' => ['required'],
        ]);

        $result = $this->coupleService->submitActivity($request->user(), $activity, $data['answer']);

        return response()->json([
            'result' => $result,
            'dashboard' => $this->coupleService->buildDashboardPayload($request->user()),
        ]);
    }

    public function postMessage(Request $request): JsonResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:1', 'max:400'],
            'message_type' => ['nullable', 'in:note,celebration,reminder'],
        ]);

        $msg = $this->coupleService->postMessage(
            $request->user(),
            $data['body'],
            $data['message_type'] ?? 'note'
        );

        return response()->json([
            'message' => $msg,
            'dashboard' => $this->coupleService->buildDashboardPayload($request->user()),
        ], 201);
    }
}
