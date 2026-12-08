<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArenaMatchRound extends Model
{
    protected $fillable = [
        'arena_match_id',
        'round_number',
        'question_id',
        'p1_answer_json',
        'p1_correct',
        'p1_time_ms',
        'p2_answer_json',
        'p2_correct',
        'p2_time_ms',
        'p1_hp_after',
        'p2_hp_after',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'p1_answer_json' => 'array',
            'p2_answer_json' => 'array',
            'p1_correct' => 'boolean',
            'p2_correct' => 'boolean',
            'resolved_at' => 'datetime',
        ];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(ArenaMatch::class, 'arena_match_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
