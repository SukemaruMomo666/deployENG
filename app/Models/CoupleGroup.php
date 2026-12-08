<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CoupleGroup extends Model
{
    protected $fillable = [
        'owner_user_id',
        'partner_user_id',
        'name',
        'invite_code',
        'status',
        'shared_streak',
        'shared_xp',
        'connected_at',
    ];

    protected function casts(): array
    {
        return [
            'shared_streak' => 'integer',
            'shared_xp' => 'integer',
            'connected_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'partner_user_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CoupleActivity::class)->latest('id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CoupleMessage::class)->latest('id');
    }

    public function includesUser(int $userId): bool
    {
        return $this->owner_user_id === $userId || $this->partner_user_id === $userId;
    }
}
