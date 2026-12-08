<?php

namespace App\Events;

use App\Models\ArenaMatch;
use App\Services\ArenaMatchService;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ArenaMatchCompleted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public ArenaMatch $match) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("arena.match.{$this->match->id}"),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'match' => app(ArenaMatchService::class)->buildPublicMatchPayload($this->match),
        ];
    }
}
