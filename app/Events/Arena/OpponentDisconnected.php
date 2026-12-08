<?php

namespace App\Events\Arena;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OpponentDisconnected implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $matchId,
        public int $userId,
        public string $displayName,
        public int $gracePeriodSeconds,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("game.match.{$this->matchId}")];
    }

    public function broadcastAs(): string
    {
        return 'OpponentDisconnected';
    }

    public function broadcastWith(): array
    {
        return [
            'match_id' => $this->matchId,
            'user_id' => $this->userId,
            'display_name' => $this->displayName,
            'grace_period_seconds' => $this->gracePeriodSeconds,
        ];
    }
}
