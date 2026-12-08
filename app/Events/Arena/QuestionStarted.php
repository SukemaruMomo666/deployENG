<?php

namespace App\Events\Arena;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class QuestionStarted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $matchId,
        public int $roundNumber,
        public array $questionPayload,
        public int $roundSeconds,
        public string $roundStartedAt,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("game.match.{$this->matchId}")];
    }

    public function broadcastAs(): string
    {
        return 'QuestionStarted';
    }

    public function broadcastWith(): array
    {
        return [
            'match_id' => $this->matchId,
            'round_number' => $this->roundNumber,
            'question' => $this->questionPayload,
            'round_seconds' => $this->roundSeconds,
            'round_started_at' => $this->roundStartedAt,
        ];
    }
}
