<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IndonesianChallenge extends Model
{
    protected $fillable = [
        'topic_slug',
        'title_id',
        'title_en',
        'common_mistake',
        'correct_expression',
        'why_it_happens_id',
        'indonesian_explanation',
        'natural_alternatives_json',
        'practice_question_json',
        'cefr_level',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'natural_alternatives_json' => 'array',
            'practice_question_json' => 'array',
            'sort_order' => 'integer',
        ];
    }
}
