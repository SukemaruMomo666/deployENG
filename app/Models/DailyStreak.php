<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyStreak extends Model
{
    protected $fillable = [
        'user_id',
        'activity_date',
        'xp_earned',
        'sessions_completed',
        'streak_count',
        'timezone',
        'recovered',
    ];

    protected function casts(): array
    {
        return [
            'recovered' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
