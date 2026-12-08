<?php

namespace App\Policies;

use App\Models\GameMatch;
use App\Models\User;

class GameMatchPolicy
{
    public function view(User $actor, GameMatch $match): bool
    {
        if ($actor->role === 'admin' || $match->status === 'waiting') {
            return true;
        }

        return $match->players()->where('user_id', $actor->id)->exists();
    }

    public function join(User $actor, GameMatch $match): bool
    {
        return ! $actor->is_banned && $match->status === 'waiting';
    }

    public function start(User $actor, GameMatch $match): bool
    {
        return ! $actor->is_banned
            && $match->players()->where('user_id', $actor->id)->exists();
    }

    public function submitAnswer(User $actor, GameMatch $match): bool
    {
        return ! $actor->is_banned
            && $match->players()->where('user_id', $actor->id)->exists();
    }

    public function heartbeat(User $actor, GameMatch $match): bool
    {
        return ! $actor->is_banned
            && $match->players()->where('user_id', $actor->id)->exists();
    }

    public function cancel(User $actor, GameMatch $match): bool
    {
        return $actor->role === 'admin'
            || (! $actor->is_banned && $match->players()->where('user_id', $actor->id)->exists());
    }

    public function complete(User $actor, GameMatch $match): bool
    {
        return $actor->role === 'admin'
            || (! $actor->is_banned && $match->players()->where('user_id', $actor->id)->exists());
    }
}
