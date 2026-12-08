<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MatchPlayer extends Model
{
    protected $fillable = [
        'game_match_id',
        'user_id',
        'slot',
        'is_ai',
        'display_name',
        'hp',
        'score',
        'correct_count',
        'wrong_count',
        'result',
        'xp_earned',
        'connection_status',
        'disconnected_at',
        'connection_token',
        'last_heartbeat_at',
    ];

    protected function casts(): array
    {
        return [
            'is_ai' => 'boolean',
            'disconnected_at' => 'datetime',
            'last_heartbeat_at' => 'datetime',
        ];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(GameMatch::class, 'game_match_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(MatchAnswer::class);
    }
}
