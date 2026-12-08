<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Collectible extends Model
{
    protected $fillable = [
        'code',
        'name',
        'category',
        'description',
        'unlock_hint',
        'visual_type',
        'accent_hex',
        'soft_hex',
    ];
}
