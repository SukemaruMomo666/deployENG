<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class GameMatch extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'invite_code',
        'mode',
        'status',
        'is_ai_opponent',
        'ai_opponent_name',
        'max_hp',
        'total_rounds',
        'current_round',
        'round_seconds',
        'grace_period_seconds',
        'winner_user_id',
        'abandoned_by_user_id',
        'rules_snapshot_json',
        'friendly_bet_note',
        'started_at',
        'countdown_ends_at',
        'round_started_at',
        'ended_at',
        'reward_idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'is_ai_opponent' => 'boolean',
            'rules_snapshot_json' => 'array',
            'started_at' => 'datetime',
            'countdown_ends_at' => 'datetime',
            'round_started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function players(): HasMany
    {
        return $this->hasMany(MatchPlayer::class)->orderBy('slot');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(MatchQuestion::class)->orderBy('round_number');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(MatchAnswer::class);
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_user_id');
    }
}
