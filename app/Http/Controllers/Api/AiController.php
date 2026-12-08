<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GeminiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiController extends Controller
{
    public function __construct(private GeminiService $gemini) {}

    public function status(): JsonResponse
    {
        $configured = $this->gemini->isConfigured();

        return response()->json([
            'gemini_configured' => $configured,
            'mode' => $configured ? 'gemini' : 'fallback',
            'model' => config('services.gemini.model', 'gemini-2.0-flash'),
        ]);
    }

    public function generateQuestions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'max:50'],
            'difficulty' => ['nullable', 'in:easy,medium,hard'],
            'count' => ['nullable', 'integer', 'min:1', 'max:5'],
        ]);

        $payload = $this->gemini->generateQuestions(
            $data['category'],
            $data['difficulty'] ?? 'medium',
            (int) ($data['count'] ?? 3)
        );

        return response()->json($payload);
    }

    public function explainGrammar(Request $request): JsonResponse
    {
        $data = $request->validate([
            'sentence' => ['required', 'string', 'min:3', 'max:350'],
        ]);

        return response()->json(
            $this->gemini->explainGrammar($data['sentence'])
        );
    }
}
