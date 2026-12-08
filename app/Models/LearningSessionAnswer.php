<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningSessionAnswer extends Model
{
    protected $fillable = [
        'learning_session_id',
        'question_id',
        'submitted_answer_json',
        'is_correct',
        'points_awarded',
        'response_time_ms',
    ];

    protected function casts(): array
    {
        return [
            'submitted_answer_json' => 'array',
            'is_correct' => 'boolean',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(LearningSession::class, 'learning_session_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
