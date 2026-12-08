<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningSession extends Model
{
    protected $fillable = [
        'user_id',
        'category_id',
        'learning_lesson_id',
        'mode',
        'difficulty',
        'question_ids_json',
        'total_questions',
        'correct_count',
        'score',
        'xp_earned',
        'status',
        'idempotency_key',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'question_ids_json' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(LearningLesson::class, 'learning_lesson_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(LearningSessionAnswer::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(LearningAttempt::class);
    }
}
