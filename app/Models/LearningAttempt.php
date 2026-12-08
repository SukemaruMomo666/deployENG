<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningAttempt extends Model
{
    protected $fillable = [
        'user_id',
        'learning_session_id',
        'learning_lesson_id',
        'question_id',
        'submitted_answer_json',
        'is_correct',
        'points_awarded',
        'response_time_ms',
        'timed_out',
        'evaluation_meta_json',
        'attempted_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_answer_json' => 'array',
            'is_correct' => 'boolean',
            'timed_out' => 'boolean',
            'evaluation_meta_json' => 'array',
            'attempted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(LearningSession::class, 'learning_session_id');
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(LearningLesson::class, 'learning_lesson_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
