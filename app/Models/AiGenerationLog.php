<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiGenerationLog extends Model
{
    protected $fillable = [
        'user_id',
        'provider',
        'model',
        'feature',
        'prompt_hash',
        'request_payload_json',
        'response_summary_json',
        'status',
        'latency_ms',
        'tokens_used',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'request_payload_json' => 'array',
            'response_summary_json' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
