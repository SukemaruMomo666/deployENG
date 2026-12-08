<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserTier extends Model
{
    protected $fillable = [
        'user_id',
        'tier_id',
        'achieved_at',
        'xp_at_achievement',
        'is_current',
    ];

    protected function casts(): array
    {
        return [
            'achieved_at' => 'datetime',
            'is_current' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tier(): BelongsTo
    {
        return $this->belongsTo(Tier::class);
    }
}
