<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CefrModule extends Model
{
    protected $fillable = [
        'cefr_level',
        'skill_track',
        'slug',
        'title_id',
        'title_en',
        'objective_id',
        'objective_en',
        'lesson_content_json',
        'practice_questions_json',
        'review_exercises_json',
        'assessment_items_json',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'lesson_content_json' => 'array',
            'practice_questions_json' => 'array',
            'review_exercises_json' => 'array',
            'assessment_items_json' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function userProgress(): HasMany
    {
        return $this->hasMany(UserCefrProgress::class);
    }
}
