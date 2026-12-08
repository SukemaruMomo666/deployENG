<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPreference extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'preferred_difficulty',
        'sound_enabled',
        'daily_reminders',
        'match_alerts',
        'reduced_motion',
        'locale',
        'ui_language',
        'english_variety',
        'show_translations_default',
        'immersion_mode',
        'timezone',
    ];

    protected function casts(): array
    {
        return [
            'sound_enabled' => 'boolean',
            'daily_reminders' => 'boolean',
            'match_alerts' => 'boolean',
            'reduced_motion' => 'boolean',
            'show_translations_default' => 'boolean',
            'immersion_mode' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
