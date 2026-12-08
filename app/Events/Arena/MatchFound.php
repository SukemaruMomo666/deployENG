<?php

namespace App\Events\Arena;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MatchFound implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $userId,
        public int $matchId,
        public string $mode,
        public string $opponentName,
        public string $status = 'countdown',
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("arena.user.{$this->userId}")];
    }

    public function broadcastAs(): string
    {
        return 'MatchFound';
    }

    public function broadcastWith(): array
    {
        return [
            'match_id' => $this->matchId,
            'mode' => $this->mode,
            'opponent_name' => $this->opponentName,
            'status' => $this->status,
        ];
    }
}
