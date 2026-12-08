<?php

use App\Models\ArenaMatch;
use App\Models\MatchPlayer;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('arena.match.{id}', function ($user, $id) {
    $match = ArenaMatch::find($id);
    if (! $match) {
        return false;
    }

    return $match->player1_id === $user->id || $match->player2_id === $user->id;
});

Broadcast::channel('game.match.{id}', function ($user, $id) {
    return MatchPlayer::where('game_match_id', (int) $id)
        ->where('user_id', $user->id)
        ->exists();
});

Broadcast::channel('arena.user.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
