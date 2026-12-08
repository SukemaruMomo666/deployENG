<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegisterExpression extends Model
{
    protected $fillable = [
        'group_key',
        'register_category',
        'expression',
        'indonesian_meaning',
        'formality_level',
        'context_id',
        'audience_id',
        'work_suitable',
        'variety',
        'example_dialogue',
        'caution_label',
        'caution_note_id',
        'cefr_level',
    ];

    protected function casts(): array
    {
        return [
            'work_suitable' => 'boolean',
        ];
    }
}
