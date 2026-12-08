<?php

namespace App\Services;

use App\Models\Question;

class AnswerEvaluationService
{
    public const SPEAKING_DISCLAIMER = 'Browser speech recognition checks approximate word overlap only and does not measure phoneme-level pronunciation accuracy.';

    public function evaluate(
        Question $question,
        mixed $submittedAnswer,
        int $responseTimeMs = 0,
        bool $timedOut = false,
        bool $enforceTimeLimit = true
    ): array {
        $expected = $question->correct_answer_json ?? [];
        $mode = $question->mode;
        $isCorrect = false;
        $correctDisplay = '';
        $meta = ['timed_out' => $timedOut];

        $timeLimitMs = ($question->time_limit_seconds ?? 0) > 0
            ? ((int) $question->time_limit_seconds * 1000) + 5000
            : null;
        if ($enforceTimeLimit && ! $timedOut && $timeLimitMs !== null && $responseTimeMs > $timeLimitMs) {
            $timedOut = true;
            $meta['timed_out'] = true;
        }

        if ($mode === 'true_false') {
            $expectedBool = (bool) ($expected['value'] ?? true);
            $correctDisplay = $expectedBool ? 'True' : 'False';

            if (! $timedOut) {
                $candidate = null;
                if (is_bool($submittedAnswer)) {
                    $candidate = $submittedAnswer;
                } elseif (is_array($submittedAnswer)) {
                    if (array_key_exists('value', $submittedAnswer)) {
                        $candidate = filter_var($submittedAnswer['value'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                    } elseif (array_key_exists('index', $submittedAnswer)) {
                        $candidate = ((int) $submittedAnswer['index']) === 0;
                    }
                } elseif (is_numeric($submittedAnswer)) {
                    $candidate = ((int) $submittedAnswer) === 0;
                } elseif (is_string($submittedAnswer)) {
                    $norm = strtolower(trim($submittedAnswer));
                    if (in_array($norm, ['true', 'false', '1', '0', 'yes', 'no'], true)) {
                        $candidate = in_array($norm, ['true', '1', 'yes'], true);
                    }
                }

                $isCorrect = $candidate !== null && $candidate === $expectedBool;
            }
        } elseif (in_array($mode, ['multiple_choice', 'vocabulary', 'listening', 'timed'], true)) {
            $expectedIndex = $expected['index'] ?? 0;
            $expectedVal = $expected['value'] ?? $expected['answer'] ?? ($question->options_json[$expectedIndex] ?? '');
            if ($expectedVal === '' && $question->relationLoaded('options')) {
                $correctOpt = $question->options->firstWhere('is_correct', true);
                if ($correctOpt) {
                    $expectedVal = $correctOpt->label;
                    $expectedIndex = $correctOpt->sort_order;
                }
            }
            $correctDisplay = (string) $expectedVal;

            if (! $timedOut) {
                if (is_array($submittedAnswer) && array_key_exists('index', $submittedAnswer)) {
                    $isCorrect = (int) $submittedAnswer['index'] === (int) $expectedIndex;
                } elseif (is_numeric($submittedAnswer)) {
                    $isCorrect = (int) $submittedAnswer === (int) $expectedIndex;
                } elseif (is_string($submittedAnswer)) {
                    $isCorrect = $this->normalizeText($submittedAnswer) === $this->normalizeText((string) $expectedVal);
                    if (! $isCorrect && $question->relationLoaded('options')) {
                        $matchedKey = $question->options->first(
                            fn ($opt) => $opt->is_correct && $this->normalizeText((string) $opt->option_key) === $this->normalizeText($submittedAnswer)
                        );
                        $isCorrect = $matchedKey !== null;
                    }
                }
            }
        } elseif (in_array($mode, ['fill_blank', 'grammar_correction'], true)) {
            $accepted = $expected['accepted'] ?? (isset($expected['value']) ? [$expected['value']] : []);
            $correctDisplay = (string) ($accepted[0] ?? '');
            $candidate = is_array($submittedAnswer)
                ? (string) ($submittedAnswer['text'] ?? $submittedAnswer['value'] ?? '')
                : (string) $submittedAnswer;

            if (! $timedOut) {
                $normCandidate = $this->normalizeText($candidate);
                foreach ($accepted as $valid) {
                    if ($normCandidate !== '' && $normCandidate === $this->normalizeText((string) $valid)) {
                        $isCorrect = true;
                        break;
                    }
                }
            }
        } elseif ($mode === 'vocabulary_matching') {
            $expectedPairs = $expected['pairs'] ?? [];
            $correctDisplay = collect($expectedPairs)
                ->map(fn ($def, $term) => "{$term} -> {$def}")
                ->implode('; ');

            $submittedPairs = is_array($submittedAnswer)
                ? ($submittedAnswer['pairs'] ?? $submittedAnswer)
                : [];

            $pairResults = [];
            $correctPairCount = 0;
            foreach ($expectedPairs as $term => $expectedDef) {
                $givenDef = is_array($submittedPairs) ? (string) ($submittedPairs[$term] ?? '') : '';
                $matched = ! $timedOut
                    && $this->normalizeText($givenDef) !== ''
                    && $this->normalizeText($givenDef) === $this->normalizeText((string) $expectedDef);
                if ($matched) {
                    $correctPairCount++;
                }
                $pairResults[$term] = [
                    'submitted' => $givenDef,
                    'expected' => (string) $expectedDef,
                    'is_correct' => $matched,
                ];
            }

            $meta['pair_results'] = $pairResults;
            $meta['correct_pairs'] = $correctPairCount;
            $meta['total_pairs'] = count($expectedPairs);
            $isCorrect = ! $timedOut && count($expectedPairs) > 0 && $correctPairCount === count($expectedPairs);
        } elseif ($mode === 'sentence_arrangement') {
            $expectedOrder = $expected['order'] ?? [];
            $correctDisplay = implode(' ', $expectedOrder);
            $submittedOrder = is_array($submittedAnswer)
                ? ($submittedAnswer['order'] ?? $submittedAnswer)
                : [];

            $meta['expected_order'] = array_values(array_map('strval', $expectedOrder));
            if (! $timedOut && is_array($submittedOrder)) {
                $isCorrect = array_values(array_map('strval', $submittedOrder))
                    === $meta['expected_order'];
            }
        } elseif ($mode === 'speaking') {
            $target = (string) ($expected['target'] ?? $question->audio_text ?? '');
            $correctDisplay = $target;
            $spoken = is_array($submittedAnswer)
                ? (string) ($submittedAnswer['transcript'] ?? $submittedAnswer['text'] ?? '')
                : (string) $submittedAnswer;

            $analysis = $this->analyzeSpeechWords($target, $timedOut ? '' : $spoken);
            $meta = array_merge($meta, $analysis, [
                'confidence_disclaimer' => self::SPEAKING_DISCLAIMER,
            ]);
            $isCorrect = ! $timedOut && $analysis['similarity_percent'] >= 72;
        }

        $points = 0;
        if ($isCorrect) {
            $baseXp = (int) ($question->xp_reward ?: ($mode === 'timed' ? 30 : 20));
            $speedBonus = $responseTimeMs > 0 && $responseTimeMs < 8000 ? 10 : 0;
            $points = $baseXp + $speedBonus;
        }

        return [
            'is_correct' => $isCorrect,
            'timed_out' => $timedOut,
            'points_awarded' => $points,
            'correct_answer_display' => $correctDisplay,
            'explanation' => $question->explanation,
            'indonesian_translation' => $question->indonesian_translation,
            'indonesian_explanation' => $question->indonesian_explanation ?: $question->explanation,
            'natural_alternatives' => $question->natural_alternatives_json ?? [],
            'evaluation_meta' => $meta,
        ];
    }

    private function normalizeText(string $text): string
    {
        $clean = strtolower(trim($text));
        $clean = preg_replace('/[^\w\s\']+/u', '', $clean) ?? $clean;

        return preg_replace('/\s+/', ' ', $clean) ?? $clean;
    }

    private function analyzeSpeechWords(string $target, string $spoken): array
    {
        $targetWords = array_values(array_filter(explode(' ', $this->normalizeText($target))));
        $spokenWords = array_values(array_filter(explode(' ', $this->normalizeText($spoken))));

        if (count($targetWords) === 0 || count($spokenWords) === 0) {
            return [
                'matched_words' => [],
                'missing_words' => $targetWords,
                'mismatched_words' => $spokenWords,
                'similarity_percent' => 0,
            ];
        }

        $matchedWords = [];
        $missingWords = [];
        foreach ($targetWords as $word) {
            if (in_array($word, $spokenWords, true)) {
                $matchedWords[] = $word;
            } else {
                $missingWords[] = $word;
            }
        }

        $mismatchedWords = array_values(array_filter(
            $spokenWords,
            fn ($word) => ! in_array($word, $targetWords, true)
        ));

        $ratio = count($matchedWords) / count($targetWords);

        return [
            'matched_words' => array_values(array_unique($matchedWords)),
            'missing_words' => array_values(array_unique($missingWords)),
            'mismatched_words' => array_values(array_unique($mismatchedWords)),
            'similarity_percent' => (int) round($ratio * 100),
        ];
    }
}
