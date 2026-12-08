<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Auth;

class AiFeedbackService
{
    public function __construct(
        private PromptRegistry $prompts,
        private GeminiClient $client,
        private AiOutputValidator $validator,
    ) {}

    public function analyze(
        string $sentence,
        ?string $targetWord = null,
        string $learningLevel = 'intermediate',
        ?int $userId = null
    ): array {
        $startedAt = microtime(true);
        $trimmed = trim($sentence);
        $resolvedUserId = $userId ?? Auth::id();

        $built = $this->prompts->buildPrompt('feedback.analysis', [
            'prefix' => $this->client->currentPrefix(),
            'sentence' => $trimmed,
            'target_word' => $targetWord ?: 'general fluency',
            'level' => $learningLevel,
        ]);

        $requestPayload = [
            'sentence' => $trimmed,
            'target_word' => $targetWord,
            'learning_level' => $learningLevel,
            'prompt_version' => $built['version'],
        ];

        $geminiRes = $this->client->requestJson(
            feature: 'feedback_analysis',
            prompt: $built['prompt'],
            requestPayload: $requestPayload,
            temperature: 0.3,
            userId: $resolvedUserId
        );

        if ($geminiRes['ok'] && is_array($geminiRes['data'])) {
            $validated = $this->validator->validateFeedback($geminiRes['data']);
            if ($validated !== null) {
                $this->client->logEvent(
                    userId: $resolvedUserId,
                    model: $geminiRes['model'],
                    feature: 'feedback_analysis',
                    promptHash: $geminiRes['prompt_hash'],
                    requestPayload: $requestPayload,
                    responseSummary: ['source' => 'gemini', 'is_natural' => $validated['is_natural']],
                    status: 'success',
                    startedAt: $startedAt,
                    tokensUsed: (int) ($geminiRes['tokens_used'] ?? 0)
                );

                return array_merge($validated, [
                    'source' => 'gemini',
                    'prompt_version' => $built['version'],
                    'original_sentence' => $trimmed,
                    'tokens_used' => (int) ($geminiRes['tokens_used'] ?? 0),
                    // Legacy field aliases preserved cleanly
                    'explanation' => $validated['grammar_explanation'],
                    'friendly_tip' => $validated['learning_tip'],
                ]);
            }

            $this->client->logEvent(
                userId: $resolvedUserId,
                model: $geminiRes['model'],
                feature: 'feedback_analysis',
                promptHash: $geminiRes['prompt_hash'],
                requestPayload: $requestPayload,
                responseSummary: ['reason' => 'invalid_feedback_schema'],
                status: 'rejected_output',
                startedAt: $startedAt,
                tokensUsed: (int) ($geminiRes['tokens_used'] ?? 0),
                errorMessage: 'Feedback payload rejected by schema/safety validator.'
            );
        }

        // Deterministic helpful fallback analyzer
        $corrected = $trimmed;
        $notes = [];
        $hasPastMarker = (bool) preg_match('/\b(yesterday|last\s+\w+|ago)\b/i', $corrected);

        if ($hasPastMarker && preg_match('/\b(he|she|it|i|we|they)\s+go\b/i', $corrected)) {
            $corrected = preg_replace('/\b(he|she|it|i|we|they)\s+go\b/i', '$1 went', $corrected) ?? $corrected;
            $notes[] = 'With past time words like "yesterday", use the past tense verb "went".';
        }

        $rules = [
            '/\bhe go\b/i' => ['he goes', 'Use "-es" ("goes") with singular third-person subjects like "he".'],
            '/\bshe go\b/i' => ['she goes', 'Use "-es" ("goes") with singular third-person subjects like "she".'],
            '/\bdid not went\b/i' => ['did not go', 'After "did not", keep the main verb in base form ("go").'],
            '/\blook forward to meet\b/i' => ['look forward to meeting', 'In "look forward to", "to" is a preposition followed by "-ing".'],
            '/\bmore better\b/i' => ['much better', '"Better" is already comparative, so pair it with "much" instead of "more".'],
        ];

        foreach ($rules as $pattern => [$replacement, $note]) {
            if (preg_match($pattern, $corrected)) {
                $corrected = preg_replace($pattern, $replacement, $corrected) ?? $corrected;
                $notes[] = $note;
            }
        }

        if ($corrected !== '' && ! preg_match('/[.!?]$/', $corrected)) {
            $corrected .= '.';
            $notes[] = 'Remember to finish sentences with clear end punctuation.';
        }
        if ($corrected !== '') {
            $corrected = ucfirst($corrected);
        }

        $grammarExp = count($notes) > 0
            ? implode(' ', $notes)
            : 'Your sentence structure reads clearly and naturally!';
        $vocabExp = $targetWord
            ? "Focus word '{$targetWord}': check whether the surrounding verbs and prepositions sound natural together."
            : 'Using specific everyday verbs and polite softeners ("could you", "usually") makes speech sound fluent.';

        $alternatives = array_values(array_unique([
            $corrected,
            preg_replace('/^(Could|Would) you/i', 'Excuse me, $1 you', $corrected) !== $corrected
                ? preg_replace('/^(Could|Would) you/i', 'Excuse me, $1 you', $corrected)
                : "Actually, {$corrected}",
        ]));

        $tip = 'Reading your sentence aloud helps you spot verb tense and preposition flow immediately.';

        $this->client->logEvent(
            userId: $resolvedUserId,
            model: $this->client->currentModel(),
            feature: 'feedback_analysis',
            promptHash: hash('sha256', $built['prompt']),
            requestPayload: $requestPayload,
            responseSummary: ['source' => 'fallback', 'is_natural' => count($notes) === 0],
            status: 'fallback',
            startedAt: $startedAt,
            tokensUsed: 0
        );

        return [
            'source' => 'fallback',
            'prompt_version' => $built['version'],
            'original_sentence' => $trimmed,
            'is_natural' => count($notes) === 0,
            'corrected_sentence' => $corrected,
            'grammar_explanation' => $grammarExp,
            'vocabulary_explanation' => $vocabExp,
            'natural_alternatives' => $alternatives,
            'learning_tip' => $tip,
            'tokens_used' => 0,
            'explanation' => $grammarExp,
            'friendly_tip' => $tip,
        ];
    }
}
