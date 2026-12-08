<?php

namespace App\Services\Arena;

class MatchStateMachine
{
    public const STATES = [
        'waiting',
        'matched',
        'countdown',
        'in_progress',
        'completed',
        'cancelled',
        'abandoned',
    ];

    public const ACTIVE_STATES = [
        'waiting',
        'matched',
        'countdown',
        'in_progress',
    ];

    private const TRANSITIONS = [
        'waiting' => ['matched', 'countdown', 'in_progress', 'cancelled'],
        'matched' => ['countdown', 'in_progress', 'cancelled', 'abandoned'],
        'countdown' => ['in_progress', 'cancelled', 'abandoned', 'completed'],
        'in_progress' => ['completed', 'abandoned'],
        'completed' => [],
        'cancelled' => [],
        'abandoned' => [],
    ];

    public function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    public function assertTransition(string $from, string $to): void
    {
        if (! $this->canTransition($from, $to)) {
            abort(422, "Invalid match state transition from '{$from}' to '{$to}'.");
        }
    }
}
