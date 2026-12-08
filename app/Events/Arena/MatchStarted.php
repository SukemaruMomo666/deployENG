<?php

namespace App\Events\Arena;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MatchStarted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $matchId,
        public string $status,
        public int $totalRounds,
        public int $roundSeconds,
        public ?string $countdownEndsAt = null,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("game.match.{$this->matchId}")];
    }

    public function broadcastAs(): string
    {
        return 'MatchStarted';
    }

    public function broadcastWith(): array
    {
        return [
            'match_id' => $this->matchId,
            'status' => $this->status,
            'total_rounds' => $this->totalRounds,
            'round_seconds' => $this->roundSeconds,
            'countdown_ends_at' => $this->countdownEndsAt,
        ];
    }
}
