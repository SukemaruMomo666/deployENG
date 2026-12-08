<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BossScenario extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'slug',
        'title',
        'setting_label',
        'boss_name',
        'boss_role',
        'difficulty',
        'personality',
        'conversation_style',
        'character_visual_json',
        'description',
        'opening_line',
        'objectives_json',
        'fallback_turns_json',
        'accent_hex',
        'soft_hex',
        'time_limit_seconds',
        'max_turns',
        'badge_code',
        'badge_title',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'character_visual_json' => 'array',
            'objectives_json' => 'array',
            'fallback_turns_json' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
