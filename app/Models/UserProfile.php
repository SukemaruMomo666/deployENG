<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'username',
        'display_name',
        'bio',
        'avatar_url',
        'avatar_disk',
        'country_code',
        'english_level',
        'cefr_level',
        'learning_goals_json',
        'weak_topics_json',
        'vocabulary_mastered_count',
        'grammar_mastery_pct',
        'native_language',
        'daily_goal_minutes',
    ];

    protected function casts(): array
    {
        return [
            'daily_goal_minutes' => 'integer',
            'learning_goals_json' => 'array',
            'weak_topics_json' => 'array',
            'vocabulary_mastered_count' => 'integer',
            'grammar_mastery_pct' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
