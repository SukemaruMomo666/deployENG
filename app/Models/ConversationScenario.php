<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConversationScenario extends Model
{
    protected $fillable = [
        'slug',
        'title_id',
        'title_en',
        'partner_name',
        'partner_role_id',
        'description_id',
        'opening_line_us_casual',
        'opening_line_us_formal',
        'opening_line_uk_casual',
        'opening_line_uk_formal',
        'objectives_id_json',
        'useful_phrases_json',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'objectives_id_json' => 'array',
            'useful_phrases_json' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ConversationSession::class);
    }
}
