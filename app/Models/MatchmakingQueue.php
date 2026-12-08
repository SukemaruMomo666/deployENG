<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchmakingQueue extends Model
{
    protected $fillable = [
        'user_id',
        'mode',
        'language_level',
        'status',
        'queued_at',
        'matched_game_match_id',
    ];

    protected function casts(): array
    {
        return [
            'queued_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function matchedMatch(): BelongsTo
    {
        return $this->belongsTo(GameMatch::class, 'matched_game_match_id');
    }
}
