<?php

namespace App\Services;

use App\Services\Ai\AiFeedbackService;
use App\Services\Ai\AiQuestionGenerationService;
use App\Services\Ai\GeminiClient;

class GeminiService
{
    public function __construct(
        private ?GeminiClient $client = null,
        private ?AiQuestionGenerationService $generator = null,
        private ?AiFeedbackService $feedback = null,
    ) {}

    public function isConfigured(): bool
    {
        return ($this->client ?? app(GeminiClient::class))->isConfigured();
    }

    public function generateQuestions(string $categorySlug, string $difficulty = 'medium', int $count = 3): array
    {
        $level = match ($difficulty) {
            'easy' => 'beginner',
            'hard' => 'upper_intermediate',
            default => 'intermediate',
        };

        return ($this->generator ?? app(AiQuestionGenerationService::class))->generate(
            category: $categorySlug,
            difficulty: $difficulty,
            learningLevel: $level,
            count: $count
        );
    }

    public function explainGrammar(string $sentence): array
    {
        return ($this->feedback ?? app(AiFeedbackService::class))->analyze($sentence);
    }

    public function callGeminiJson(string $model, string $prompt, float $temperature = 0.45): ?array
    {
        $res = ($this->client ?? app(GeminiClient::class))->requestJson(
            feature: 'custom_prompt',
            prompt: $prompt,
            temperature: $temperature,
            useCache: false
        );

        return $res['ok'] ? $res['data'] : null;
    }
}
