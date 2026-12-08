<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchAnswer extends Model
{
    protected $fillable = [
        'game_match_id',
        'match_question_id',
        'match_player_id',
        'user_id',
        'submitted_answer_json',
        'is_correct',
        'points_awarded',
        'hp_delta',
        'response_time_ms',
        'timed_out',
    ];

    protected function casts(): array
    {
        return [
            'submitted_answer_json' => 'array',
            'is_correct' => 'boolean',
            'timed_out' => 'boolean',
        ];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(GameMatch::class, 'game_match_id');
    }

    public function matchQuestion(): BelongsTo
    {
        return $this->belongsTo(MatchQuestion::class);
    }

    public function matchPlayer(): BelongsTo
    {
        return $this->belongsTo(MatchPlayer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
