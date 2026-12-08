<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Quest extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'title',
        'description',
        'type',
        'target_count',
        'xp_reward',
        'gems_reward',
        'is_daily',
        'period',
    ];

    protected function casts(): array
    {
        return [
            'is_daily' => 'boolean',
        ];
    }
}
