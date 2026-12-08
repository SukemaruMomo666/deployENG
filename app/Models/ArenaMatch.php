<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArenaMatch extends Model
{
    protected $fillable = [
        'invite_code',
        'player1_id',
        'player2_id',
        'is_ai_opponent',
        'ai_opponent_name',
        'status',
        'current_round',
        'total_rounds',
        'player1_hp',
        'player2_hp',
        'player1_score',
        'player2_score',
        'winner_id',
        'friendly_bet_note',
        'rules_snapshot_json',
        'question_ids_json',
        'round_started_at',
        'started_at',
        'completed_at',
        'last_heartbeat_p1',
        'last_heartbeat_p2',
    ];

    protected function casts(): array
    {
        return [
            'is_ai_opponent' => 'boolean',
            'rules_snapshot_json' => 'array',
            'question_ids_json' => 'array',
            'round_started_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'last_heartbeat_p1' => 'datetime',
            'last_heartbeat_p2' => 'datetime',
        ];
    }

    public function player1(): BelongsTo
    {
        return $this->belongsTo(User::class, 'player1_id');
    }

    public function player2(): BelongsTo
    {
        return $this->belongsTo(User::class, 'player2_id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    public function rounds(): HasMany
    {
        return $this->hasMany(ArenaMatchRound::class)->orderBy('round_number');
    }
}
