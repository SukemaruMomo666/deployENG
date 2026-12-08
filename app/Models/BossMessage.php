<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BossMessage extends Model
{
    protected $fillable = [
        'boss_session_id',
        'sender',
        'content',
        'turn_number',
        'score_delta',
        'feedback_json',
    ];

    protected function casts(): array
    {
        return [
            'feedback_json' => 'array',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(BossSession::class, 'boss_session_id');
    }
}
