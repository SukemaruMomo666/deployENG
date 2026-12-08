<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewProfile(User $actor, User $target): bool
    {
        return $actor->id === $target->id || $actor->role === 'admin';
    }

    public function updateProfile(User $actor, User $target): bool
    {
        return ($actor->id === $target->id && ! $actor->is_banned) || $actor->role === 'admin';
    }

    public function updateAvatar(User $actor, User $target): bool
    {
        return ($actor->id === $target->id && ! $actor->is_banned) || $actor->role === 'admin';
    }

    public function viewStatistics(User $actor, User $target): bool
    {
        return $actor->id === $target->id || $actor->role === 'admin';
    }

    public function viewHistory(User $actor, User $target): bool
    {
        return $actor->id === $target->id || $actor->role === 'admin';
    }
}
