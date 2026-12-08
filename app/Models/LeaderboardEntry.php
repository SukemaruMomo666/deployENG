<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaderboardEntry extends Model
{
    protected $fillable = [
        'leaderboard_season_id',
        'user_id',
        'tier_id',
        'season_xp',
        'wins',
        'losses',
        'draws',
        'rank_position',
    ];

    public function season(): BelongsTo
    {
        return $this->belongsTo(LeaderboardSeason::class, 'leaderboard_season_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tier(): BelongsTo
    {
        return $this->belongsTo(Tier::class);
    }
}
