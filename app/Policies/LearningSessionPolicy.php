<?php

namespace App\Policies;

use App\Models\LearningSession;
use App\Models\User;

class LearningSessionPolicy
{
    public function view(User $actor, LearningSession $session): bool
    {
        return $actor->id === $session->user_id || $actor->role === 'admin';
    }

    public function submitAnswer(User $actor, LearningSession $session): bool
    {
        return $actor->id === $session->user_id && ! $actor->is_banned;
    }

    public function complete(User $actor, LearningSession $session): bool
    {
        return $actor->id === $session->user_id && ! $actor->is_banned;
    }
}
