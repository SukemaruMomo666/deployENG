<?php

namespace App\Policies;

use App\Models\BossSession;
use App\Models\User;

class BossSessionPolicy
{
    public function view(User $actor, BossSession $session): bool
    {
        return $actor->id === $session->user_id || $actor->role === 'admin';
    }

    public function sendTurn(User $actor, BossSession $session): bool
    {
        return $actor->id === $session->user_id && ! $actor->is_banned;
    }
}
