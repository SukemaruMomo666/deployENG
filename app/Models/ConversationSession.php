<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConversationSession extends Model
{
    protected $fillable = [
        'user_id',
        'conversation_scenario_id',
        'difficulty',
        'variety',
        'style',
        'status',
        'turn_count',
        'messages_json',
        'evaluation_json',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'turn_count' => 'integer',
            'messages_json' => 'array',
            'evaluation_json' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(ConversationScenario::class, 'conversation_scenario_id');
    }
}
