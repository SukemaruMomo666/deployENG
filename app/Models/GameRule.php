<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameRule extends Model
{
    protected $fillable = ['key', 'value_json', 'description'];

    protected function casts(): array
    {
        return [
            'value_json' => 'array',
        ];
    }
}
