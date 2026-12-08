<?php

namespace App\Events\Arena;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MatchCompleted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $matchId,
        public string $status,
        public ?int $winnerUserId,
        public array $summary,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("game.match.{$this->matchId}")];
    }

    public function broadcastAs(): string
    {
        return 'MatchCompleted';
    }

    public function broadcastWith(): array
    {
        return [
            'match_id' => $this->matchId,
            'status' => $this->status,
            'winner_user_id' => $this->winnerUserId,
            'summary' => $this->summary,
        ];
    }
}
