<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoupleMessage extends Model
{
    protected $fillable = [
        'couple_group_id',
        'user_id',
        'message_type',
        'body',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(CoupleGroup::class, 'couple_group_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
