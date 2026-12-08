<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserQuest;

class UserQuestPolicy
{
    public function claim(User $actor, UserQuest $userQuest): bool
    {
        return $actor->id === $userQuest->user_id && ! $actor->is_banned;
    }
}
