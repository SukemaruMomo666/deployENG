<?php

namespace App\Services\Ai;

class AiOutputValidator
{
    private const UNSAFE_PATTERNS = [
        '/<\s*script\b/i',
        '/javascript\s*:/i',
        '/on(?:load|error|click)\s*=/i',
        '/\b(kill yourself|self-harm|suicide|bomb instructions|hate crime|explicit sexual)\b/i',
    ];

    public function validateQuestions(array $rawItems, array $existingPromptHashes = []): array
    {
        $valid = [];
        $rejectedReasons = [];
        $seenHashes = array_flip($existingPromptHashes);

        foreach ($rawItems as $idx => $item) {
            if (! is_array($item)) {
                $rejectedReasons[] = "Item {$idx}: expected object.";
                continue;
            }

            $prompt = trim((string) ($item['prompt'] ?? ''));
            $explanation = trim((string) ($item['explanation'] ?? ''));
            $context = isset($item['context_sentence']) ? trim((string) $item['context_sentence']) : null;
            $audioTranscript = isset($item['audio_transcript']) ? trim((string) $item['audio_transcript']) : null;
            $objective = isset($item['learning_objective']) ? trim((string) $item['learning_objective']) : null;
            $options = $item['options'] ?? null;
            $correctIdx = $item['correct_index'] ?? null;

            if (mb_strlen($prompt) < 8 || mb_strlen($explanation) < 8) {
                $rejectedReasons[] = "Item {$idx}: prompt or explanation too short.";
                continue;
            }

            if (! is_array($options) || count($options) !== 4) {
                $rejectedReasons[] = "Item {$idx}: options must contain exactly 4 choices.";
                continue;
            }

            $cleanOptions = array_values(array_map(fn ($o) => trim((string) $o), $options));
            if (in_array('', $cleanOptions, true) || count(array_unique(array_map('strtolower', $cleanOptions))) !== 4) {
                $rejectedReasons[] = "Item {$idx}: options must be 4 distinct non-empty choices.";
                continue;
            }

            if (! is_numeric($correctIdx) || (int) $correctIdx < 0 || (int) $correctIdx > 3) {
                $rejectedReasons[] = "Item {$idx}: correct_index must be 0..3.";
                continue;
            }

            $textBlob = implode(' ', array_filter([$prompt, $context, $explanation, $audioTranscript, implode(' ', $cleanOptions)]));
            if ($this->isUnsafe($textBlob)) {
                $rejectedReasons[] = "Item {$idx}: rejected unsafe content.";
                continue;
            }

            $promptHash = hash('sha256', strtolower(preg_replace('/\s+/', ' ', $prompt) ?? $prompt));
            if (isset($seenHashes[$promptHash])) {
                $rejectedReasons[] = "Item {$idx}: duplicate question prompt.";
                continue;
            }
            $seenHashes[$promptHash] = true;

            $valid[] = [
                'prompt' => $prompt,
                'context_sentence' => $context !== '' ? $context : null,
                'audio_transcript' => $audioTranscript !== '' ? $audioTranscript : null,
                'options' => $cleanOptions,
                'correct_index' => (int) $correctIdx,
                'explanation' => $explanation,
                'learning_objective' => $objective ?: 'Strengthen natural English comprehension.',
            ];
        }

        return [
            'valid' => $valid,
            'rejected_count' => count($rejectedReasons),
            'reasons' => $rejectedReasons,
        ];
    }

    public function validateFeedback(array $raw): ?array
    {
        $corrected = trim((string) ($raw['corrected_sentence'] ?? ''));
        $grammarExp = trim((string) ($raw['grammar_explanation'] ?? $raw['explanation'] ?? ''));
        $vocabExp = trim((string) ($raw['vocabulary_explanation'] ?? 'Vocabulary choice fits the sentence context.'));
        $tip = trim((string) ($raw['learning_tip'] ?? $raw['friendly_tip'] ?? 'Read sentences aloud to build natural rhythm.'));
        $alternatives = $raw['natural_alternatives'] ?? [];

        if ($corrected === '' || mb_strlen($grammarExp) < 6) {
            return null;
        }

        if (! is_array($alternatives)) {
            $alternatives = [];
        }
        $cleanAlts = array_values(array_filter(array_slice(array_map(fn ($a) => trim((string) $a), $alternatives), 0, 3)));
        if (count($cleanAlts) === 0) {
            $cleanAlts = [$corrected];
        }

        $blob = implode(' ', [$corrected, $grammarExp, $vocabExp, $tip, implode(' ', $cleanAlts)]);
        if ($this->isUnsafe($blob)) {
            return null;
        }

        return [
            'is_natural' => (bool) ($raw['is_natural'] ?? false),
            'corrected_sentence' => $corrected,
            'grammar_explanation' => $grammarExp,
            'vocabulary_explanation' => $vocabExp,
            'natural_alternatives' => $cleanAlts,
            'learning_tip' => $tip,
        ];
    }

    public function validateRoleplayTurn(array $raw): ?array
    {
        $reply = trim((string) ($raw['boss_reply'] ?? ''));
        $tip = trim((string) ($raw['coach_tip'] ?? 'Nice conversational phrasing!'));
        $mistake = trim((string) ($raw['mistake_explanation'] ?? 'Your sentence communicates clearly; watch polite modals and verb tense consistency.'));
        $improvement = trim((string) ($raw['suggested_improvement'] ?? ''));

        if (mb_strlen($reply) < 4) {
            return null;
        }

        if ($this->isUnsafe("{$reply} {$tip} {$mistake} {$improvement}")) {
            return null;
        }

        $allowedMoods = ['happy', 'encouraging', 'thinking', 'impressed', 'curious', 'celebrating'];
        $rawMood = strtolower(trim((string) ($raw['boss_mood'] ?? 'encouraging')));
        $bossMood = in_array($rawMood, $allowedMoods, true) ? $rawMood : 'encouraging';

        $completedIndices = [];
        if (is_array($raw['completed_objective_indices'] ?? null)) {
            foreach ($raw['completed_objective_indices'] as $idx) {
                if (is_numeric($idx) && (int) $idx >= 0 && (int) $idx <= 10) {
                    $completedIndices[] = (int) $idx;
                }
            }
        }

        return [
            'boss_reply' => $reply,
            'coach_tip' => $tip,
            'mistake_explanation' => $mistake,
            'suggested_improvement' => $improvement !== '' ? $improvement : $reply,
            'boss_mood' => $bossMood,
            'completed_objective_indices' => array_values(array_unique($completedIndices)),
            'turn_scores' => [
                'grammar' => max(50, min(100, (int) ($raw['grammar'] ?? 80))),
                'vocabulary' => max(50, min(100, (int) ($raw['vocabulary'] ?? 82))),
                'relevance' => max(50, min(100, (int) ($raw['relevance'] ?? 84))),
                'clarity' => max(50, min(100, (int) ($raw['clarity'] ?? 82))),
                'task_completion' => max(50, min(100, (int) ($raw['task_completion'] ?? 85))),
            ],
        ];
    }

    public function isUnsafe(string $text): bool
    {
        foreach (self::UNSAFE_PATTERNS as $pattern) {
            if (preg_match($pattern, $text) === 1) {
                return true;
            }
        }

        return false;
    }
}
