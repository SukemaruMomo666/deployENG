<?php

namespace App\Services;

use InvalidArgumentException;

class QuestionSchemaValidator
{
    public const SCHEMA_VERSION = '1.0';

    public const QUESTION_TYPES = [
        'multiple_choice',
        'true_false',
        'fill_blank',
        'grammar_correction',
        'vocabulary_matching',
        'sentence_arrangement',
        'listening',
        'speaking',
        'vocabulary',
        'timed',
    ];

    public const LANGUAGE_LEVELS = [
        'beginner',
        'elementary',
        'intermediate',
        'upper_intermediate',
        'advanced',
    ];

    public function validatePayload(array $payload): void
    {
        $schemaVersion = (string) ($payload['schema_version'] ?? self::SCHEMA_VERSION);
        if ($schemaVersion !== self::SCHEMA_VERSION) {
            throw new InvalidArgumentException("Unsupported question schema_version '{$schemaVersion}'.");
        }

        $mode = (string) ($payload['mode'] ?? '');
        if (! in_array($mode, self::QUESTION_TYPES, true)) {
            throw new InvalidArgumentException("Invalid question type '{$mode}'.");
        }

        $level = (string) ($payload['language_level'] ?? 'intermediate');
        if (! in_array($level, self::LANGUAGE_LEVELS, true)) {
            throw new InvalidArgumentException("Invalid language_level '{$level}'.");
        }

        $correct = $payload['correct_answer_json'] ?? null;
        if (! is_array($correct)) {
            throw new InvalidArgumentException('correct_answer_json must be an array.');
        }

        match ($mode) {
            'true_false' => $this->assertHasKey($correct, 'value'),
            'fill_blank', 'grammar_correction' => $this->assertArrayKey($correct, 'accepted'),
            'vocabulary_matching' => $this->assertArrayKey($correct, 'pairs'),
            'sentence_arrangement' => $this->assertArrayKey($correct, 'order'),
            'speaking' => $this->assertHasKey($correct, 'target'),
            default => null,
        };
    }

    private function assertHasKey(array $data, string $key): void
    {
        if (! array_key_exists($key, $data)) {
            throw new InvalidArgumentException("Question answer payload requires key '{$key}'.");
        }
    }

    private function assertArrayKey(array $data, string $key): void
    {
        if (! isset($data[$key]) || ! is_array($data[$key]) || count($data[$key]) === 0) {
            throw new InvalidArgumentException("Question answer payload requires non-empty array '{$key}'.");
        }
    }
}
