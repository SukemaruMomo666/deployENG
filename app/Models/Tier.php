<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tier extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'sort_order',
        'min_xp',
        'max_xp',
        'badge_color',
        'soft_color',
        'icon',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'current_tier_id');
    }
}
