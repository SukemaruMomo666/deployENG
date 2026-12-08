<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserCollectible extends Model
{
    protected $fillable = [
        'user_id',
        'collectible_id',
        'is_favorite',
        'unlocked_at',
    ];

    protected function casts(): array
    {
        return [
            'is_favorite' => 'boolean',
            'unlocked_at' => 'datetime',
        ];
    }

    public function collectible(): BelongsTo
    {
        return $this->belongsTo(Collectible::class);
    }
}
