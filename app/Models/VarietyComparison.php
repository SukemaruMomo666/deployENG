<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VarietyComparison extends Model
{
    protected $fillable = [
        'category',
        'slug',
        'us_expression',
        'uk_expression',
        'us_ipa',
        'uk_ipa',
        'indonesian_meaning',
        'example_us',
        'example_uk',
        'example_id',
        'usage_context_id',
        'pronunciation_guidance_id',
        'cultural_note_id',
        'cefr_level',
    ];
}
