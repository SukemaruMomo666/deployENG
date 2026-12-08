<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class XpTransaction extends Model
{
    protected $fillable = [
        'user_id',
        'idempotency_key',
        'source_type',
        'source_id',
        'xp_delta',
        'gems_delta',
        'balance_after_xp',
        'description',
        'metadata_json',
    ];

    protected function casts(): array
    {
        return [
            'metadata_json' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new RuntimeException('XP transaction ledger entries are immutable.');
        });

        static::deleting(function () {
            throw new RuntimeException('XP transaction ledger entries are immutable.');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
