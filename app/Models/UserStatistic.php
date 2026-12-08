<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserStatistic extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'total_xp',
        'current_level',
        'lessons_completed',
        'questions_answered',
        'questions_correct',
        'matches_played',
        'matches_won',
        'matches_lost',
        'matches_drawn',
        'boss_wins',
        'total_study_minutes',
        'last_studied_at',
    ];

    protected function casts(): array
    {
        return [
            'last_studied_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
