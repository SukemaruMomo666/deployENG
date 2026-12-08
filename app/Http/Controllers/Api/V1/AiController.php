<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\AiFeedbackRequest;
use App\Http\Requests\V1\AiGenerateQuestionsRequest;
use App\Jobs\GenerateAiQuestionsJob;
use App\Models\BossScenario;
use App\Services\Ai\AiAdaptiveCoachService;
use App\Services\Ai\AiFeedbackService;
use App\Services\Ai\AiQuestionGenerationService;
use App\Services\Ai\AiTutorService;
use App\Services\Ai\GeminiClient;
use App\Services\Ai\PromptRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AiController extends Controller
{
    public function __construct(
        private GeminiClient $client,
        private PromptRegistry $prompts,
        private AiQuestionGenerationService $generator,
        private AiFeedbackService $feedbackService,
        private AiAdaptiveCoachService $adaptiveCoach,
    ) {}

    public function status(): JsonResponse
    {
        $configured = $this->client->isConfigured();

        return response()->json([
            'gemini_configured' => $configured,
            'mode' => $configured ? 'gemini' : 'fallback',
            'model' => $this->client->currentModel(),
            'prompt_version' => $this->prompts->version(),
            'supported_generators' => AiQuestionGenerationService::GENERATORS,
            'supported_scenarios' => BossScenario::where('is_active', true)->pluck('slug')->values()->all(),
        ]);
    }

    public function generateQuestions(AiGenerateQuestionsRequest $request): JsonResponse
    {
        $data = $request->validated();
        $category = (string) $data['category'];
        $difficulty = (string) ($data['difficulty'] ?? 'medium');
        $level = (string) ($data['learning_level'] ?? match ($difficulty) {
            'easy' => 'beginner',
            'hard' => 'upper_intermediate',
            default => 'intermediate',
        });
        $count = (int) ($data['count'] ?? 3);
        $objectives = $data['learning_objectives'] ?? null;

        if ((bool) ($data['async'] ?? false)) {
            $jobId = (string) Str::uuid();
            Cache::put("ai_job:{$jobId}", [
                'job_id' => $jobId,
                'user_id' => $request->user()->id,
                'status' => 'queued',
                'result' => null,
            ], 1800);

            GenerateAiQuestionsJob::dispatch(
                jobId: $jobId,
                userId: $request->user()->id,
                category: $category,
                difficulty: $difficulty,
                learningLevel: $level,
                count: $count,
                learningObjectives: $objectives
            );

            return response()->json([
                'job_id' => $jobId,
                'status' => 'queued',
            ], 202);
        }

        $result = $this->generator->generate(
            category: $category,
            difficulty: $difficulty,
            learningLevel: $level,
            count: $count,
            learningObjectives: $objectives,
            userId: $request->user()->id
        );

        return response()->json($result);
    }

    public function jobStatus(Request $request, string $jobId): JsonResponse
    {
        $payload = Cache::get("ai_job:{$jobId}");
        if (! is_array($payload)) {
            return response()->json(['message' => 'AI generation job not found.'], 404);
        }

        if ((int) ($payload['user_id'] ?? 0) !== $request->user()->id && $request->user()->role !== 'admin') {
            abort(403, 'Forbidden');
        }

        return response()->json($payload);
    }

    public function feedback(AiFeedbackRequest $request): JsonResponse
    {
        $data = $request->validated();
        $level = (string) ($data['learning_level'] ?? $request->user()->profile?->english_level ?? 'intermediate');

        $result = $this->feedbackService->analyze(
            sentence: (string) $data['sentence'],
            targetWord: $data['target_word'] ?? null,
            learningLevel: $level,
            userId: $request->user()->id
        );

        return response()->json($result);
    }

    public function adaptivePlan(Request $request): JsonResponse
    {
        return response()->json(
            $this->adaptiveCoach->buildPlan($request->user())
        );
    }

    public function prompts(): JsonResponse
    {
        return response()->json([
            'version' => $this->prompts->version(),
            'prompts' => $this->prompts->catalog(),
        ]);
    }

    public function tutor(Request $request, AiTutorService $tutor): JsonResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'min:2', 'max:600'],
            'mode' => ['nullable', 'in:general,grammar,vocabulary,us_uk,slang_idiom,correct_sentence,practice'],
        ]);

        return response()->json(
            $tutor->ask(
                $request->user()->loadMissing(['profile', 'preference']),
                (string) $data['question'],
                (string) ($data['mode'] ?? 'general')
            )
        );
    }
}
