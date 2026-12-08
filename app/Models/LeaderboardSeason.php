<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaderboardSeason extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name',
        'period_type',
        'starts_at',
        'ends_at',
        'timezone',
        'is_active',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LeaderboardEntry::class);
    }
}
