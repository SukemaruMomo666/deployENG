<?php

namespace App\Events\Arena;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AnswerSubmitted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $matchId,
        public int $roundNumber,
        public int $playerId,
        public ?int $userId,
        public bool $timedOut = false,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("game.match.{$this->matchId}")];
    }

    public function broadcastAs(): string
    {
        return 'AnswerSubmitted';
    }

    public function broadcastWith(): array
    {
        return [
            'match_id' => $this->matchId,
            'round_number' => $this->roundNumber,
            'player_id' => $this->playerId,
            'user_id' => $this->userId,
            'timed_out' => $this->timedOut,
        ];
    }
}
