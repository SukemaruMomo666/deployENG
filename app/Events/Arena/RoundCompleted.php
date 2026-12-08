<?php

namespace App\Events\Arena;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RoundCompleted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $matchId,
        public int $roundNumber,
        public string $correctAnswer,
        public string $explanation,
        public array $playerResults,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("game.match.{$this->matchId}")];
    }

    public function broadcastAs(): string
    {
        return 'RoundCompleted';
    }

    public function broadcastWith(): array
    {
        return [
            'match_id' => $this->matchId,
            'round_number' => $this->roundNumber,
            'correct_answer' => $this->correctAnswer,
            'explanation' => $this->explanation,
            'player_results' => $this->playerResults,
        ];
    }
}
