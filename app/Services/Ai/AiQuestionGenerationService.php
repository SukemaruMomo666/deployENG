<?php

namespace App\Services\Ai;

use App\Models\Category;
use App\Models\Question;
use Illuminate\Support\Facades\Auth;

class AiQuestionGenerationService
{
    public const GENERATORS = ['grammar', 'vocabulary', 'conversation', 'listening', 'scenario'];

    public function __construct(
        private PromptRegistry $prompts,
        private GeminiClient $client,
        private AiOutputValidator $validator,
    ) {}

    public function generate(
        string $category = 'grammar',
        string $difficulty = 'medium',
        string $learningLevel = 'intermediate',
        int $count = 3,
        array|string|null $learningObjectives = null,
        ?int $userId = null
    ): array {
        $startedAt = microtime(true);
        $resolvedUserId = $userId ?? Auth::id();
        $domain = $this->normalizeGenerator($category);
        $templateKey = "question_generation.{$domain}";
        $objectivesText = is_array($learningObjectives)
            ? implode('; ', array_filter($learningObjectives))
            : trim((string) ($learningObjectives ?? ''));
        if ($objectivesText === '') {
            $objectivesText = "Build practical {$domain} fluency at {$learningLevel} level.";
        }

        $built = $this->prompts->buildPrompt($templateKey, [
            'prefix' => $this->client->currentPrefix(),
            'count' => $count,
            'difficulty' => $difficulty,
            'level' => $learningLevel,
            'objectives' => $objectivesText,
        ]);

        $existingHashes = Question::pluck('prompt')
            ->map(fn ($p) => hash('sha256', strtolower(preg_replace('/\s+/', ' ', (string) $p) ?? (string) $p)))
            ->all();

        $requestPayload = [
            'category' => $category,
            'generator' => $domain,
            'difficulty' => $difficulty,
            'learning_level' => $learningLevel,
            'count' => $count,
            'learning_objectives' => $objectivesText,
            'prompt_version' => $built['version'],
        ];

        $rejectedCount = 0;
        $rejectedReasons = [];

        $geminiRes = $this->client->requestJson(
            feature: "question_generation.{$domain}",
            prompt: $built['prompt'],
            requestPayload: $requestPayload,
            userId: $resolvedUserId
        );

        if ($geminiRes['ok'] && is_array($geminiRes['data']['questions'] ?? null)) {
            $validation = $this->validator->validateQuestions(
                $geminiRes['data']['questions'],
                $existingHashes
            );
            $rejectedCount = $validation['rejected_count'];
            $rejectedReasons = $validation['reasons'];

            if (count($validation['valid']) > 0) {
                $this->client->logEvent(
                    userId: $resolvedUserId,
                    model: $geminiRes['model'],
                    feature: "question_generation.{$domain}",
                    promptHash: $geminiRes['prompt_hash'],
                    requestPayload: $requestPayload,
                    responseSummary: [
                        'source' => 'gemini',
                        'valid_count' => count($validation['valid']),
                        'rejected_count' => $rejectedCount,
                        'cached' => (bool) ($geminiRes['cached'] ?? false),
                    ],
                    status: 'success',
                    startedAt: $startedAt,
                    tokensUsed: (int) ($geminiRes['tokens_used'] ?? 0)
                );

                return [
                    'source' => 'gemini',
                    'prompt_version' => $built['version'],
                    'generator' => $domain,
                    'category' => $category,
                    'difficulty' => $difficulty,
                    'learning_level' => $learningLevel,
                    'tokens_used' => (int) ($geminiRes['tokens_used'] ?? 0),
                    'cached' => (bool) ($geminiRes['cached'] ?? false),
                    'rejected_count' => $rejectedCount,
                    'questions' => array_slice($validation['valid'], 0, $count),
                ];
            }

            $this->client->logEvent(
                userId: $resolvedUserId,
                model: $geminiRes['model'],
                feature: "question_generation.{$domain}",
                promptHash: $geminiRes['prompt_hash'],
                requestPayload: $requestPayload,
                responseSummary: [
                    'rejected_count' => $rejectedCount,
                    'reasons' => $rejectedReasons,
                ],
                status: 'rejected_output',
                startedAt: $startedAt,
                tokensUsed: (int) ($geminiRes['tokens_used'] ?? 0),
                errorMessage: 'Generated items rejected by schema/safety validator; fallback activated.'
            );
        }

        // Fallback Question Bank (DB questions + structured domain templates)
        $fallbackQuestions = $this->buildFallbackQuestions($domain, $category, $difficulty, $learningLevel, $count);

        $this->client->logEvent(
            userId: $resolvedUserId,
            model: $this->client->currentModel(),
            feature: "question_generation.{$domain}",
            promptHash: hash('sha256', $built['prompt']),
            requestPayload: $requestPayload,
            responseSummary: [
                'source' => 'fallback',
                'generated' => count($fallbackQuestions),
                'rejected_count' => $rejectedCount,
            ],
            status: 'fallback',
            startedAt: $startedAt,
            tokensUsed: 0
        );

        return [
            'source' => 'fallback',
            'prompt_version' => $built['version'],
            'generator' => $domain,
            'category' => $category,
            'difficulty' => $difficulty,
            'learning_level' => $learningLevel,
            'tokens_used' => 0,
            'cached' => false,
            'rejected_count' => $rejectedCount,
            'questions' => $fallbackQuestions,
        ];
    }

    private function normalizeGenerator(string $category): string
    {
        $slug = strtolower(trim($category));
        if (in_array($slug, self::GENERATORS, true)) {
            return $slug;
        }
        if (str_contains($slug, 'vocab') || $slug === 'idioms') {
            return 'vocabulary';
        }
        if (str_contains($slug, 'listen')) {
            return 'listening';
        }
        if (str_contains($slug, 'convo') || str_contains($slug, 'dialog')) {
            return 'conversation';
        }
        if (str_contains($slug, 'real') || str_contains($slug, 'scenario')) {
            return 'scenario';
        }

        return 'grammar';
    }

    private function buildFallbackQuestions(
        string $domain,
        string $categorySlug,
        string $difficulty,
        string $learningLevel,
        int $count
    ): array {
        $cat = Category::where('slug', $categorySlug)->first();
        $modeFilter = match ($domain) {
            'vocabulary' => ['vocabulary', 'multiple_choice'],
            'listening' => ['listening'],
            default => ['multiple_choice', 'vocabulary', 'timed'],
        };

        $dbItems = Question::query()
            ->when($cat, fn ($q) => $q->where('category_id', $cat->id))
            ->where('is_approved', true)
            ->whereIn('mode', $modeFilter)
            ->inRandomOrder()
            ->limit($count)
            ->get()
            ->filter(fn (Question $q) => is_array($q->options_json) && count($q->options_json) >= 4)
            ->map(fn (Question $q) => [
                'id' => $q->id,
                'prompt' => $q->prompt,
                'context_sentence' => $q->context_sentence,
                'audio_transcript' => $q->audio_text,
                'options' => array_slice(array_values(array_map('strval', $q->options_json)), 0, 4),
                'correct_index' => (int) ($q->correct_answer_json['index'] ?? 0),
                'explanation' => $q->explanation,
                'learning_objective' => $q->learning_objective ?: "Practice {$domain} ({$learningLevel}).",
            ])
            ->values()
            ->all();

        $templates = $this->domainFallbackTemplates($domain);
        $combined = $dbItems;
        foreach ($templates as $tpl) {
            if (count($combined) >= $count) {
                break;
            }
            $combined[] = $tpl;
        }

        if (count($combined) < $count) {
            $extra = Question::where('is_approved', true)
                ->whereIn('mode', ['multiple_choice', 'vocabulary'])
                ->inRandomOrder()
                ->limit($count - count($combined))
                ->get()
                ->filter(fn (Question $q) => is_array($q->options_json) && count($q->options_json) >= 4)
                ->map(fn (Question $q) => [
                    'id' => $q->id,
                    'prompt' => $q->prompt,
                    'context_sentence' => $q->context_sentence,
                    'audio_transcript' => null,
                    'options' => array_slice(array_values(array_map('strval', $q->options_json)), 0, 4),
                    'correct_index' => (int) ($q->correct_answer_json['index'] ?? 0),
                    'explanation' => $q->explanation,
                    'learning_objective' => "Practice {$domain} ({$difficulty}).",
                ])
                ->all();
            $combined = array_merge($combined, $extra);
        }

        return array_slice($combined, 0, $count);
    }

    private function domainFallbackTemplates(string $domain): array
    {
        if ($domain === 'conversation') {
            return [
                [
                    'prompt' => 'A classmate invites you to study, but you already have plans. Which reply is polite and natural?',
                    'context_sentence' => 'Noah asks: "Want to review flashcards at 4 PM?"',
                    'audio_transcript' => null,
                    'options' => [
                        'Thanks for asking! I already have plans at four, how about tomorrow?',
                        'No, go away now.',
                        'I cannot study forever.',
                        'Why did you ask me that?',
                    ],
                    'correct_index' => 0,
                    'explanation' => 'Thanking the speaker and offering an alternative keeps the invitation warm and polite.',
                    'learning_objective' => 'Decline invitations politely with an alternative time.',
                ],
            ];
        }

        if ($domain === 'scenario') {
            return [
                [
                    'prompt' => 'At a clothing store exchange desk, how do you politely ask to swap sizes?',
                    'context_sentence' => 'You brought your receipt for a medium sweater that feels too tight.',
                    'audio_transcript' => null,
                    'options' => [
                        'Excuse me, could I exchange this sweater for a large? Here is my receipt.',
                        'Give me a large right now.',
                        'This sweater broken, fix it.',
                        'Where do you buy clothes?',
                    ],
                    'correct_index' => 0,
                    'explanation' => '"Could I exchange ... for ...?" is the standard polite phrasing at customer service desks.',
                    'learning_objective' => 'Handle store exchanges politely in everyday shopping scenarios.',
                ],
            ];
        }

        if ($domain === 'listening') {
            return [
                [
                    'prompt' => 'After hearing: "Our train departs from Track 7 at 9:15 AM", what should you do?',
                    'context_sentence' => 'Listen carefully to platform and time details.',
                    'audio_transcript' => 'Our train departs from Track 7 at 9:15 AM.',
                    'options' => [
                        'Head to Track 7 before 9:15 AM',
                        'Wait at Track 9 until 7:15 PM',
                        'Cancel the ticket',
                        'Board at Gate 15',
                    ],
                    'correct_index' => 0,
                    'explanation' => 'The announcement specifies Track 7 at 9:15 AM.',
                    'learning_objective' => 'Identify track numbers and departure times in announcements.',
                ],
            ];
        }

        return [];
    }
}
