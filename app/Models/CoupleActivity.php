<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoupleActivity extends Model
{
    protected $fillable = [
        'couple_group_id',
        'activity_type',
        'title_id',
        'prompt_payload_json',
        'created_by_user_id',
        'status',
        'owner_submission_json',
        'partner_submission_json',
        'winner_user_id',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'prompt_payload_json' => 'array',
            'owner_submission_json' => 'array',
            'partner_submission_json' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(CoupleGroup::class, 'couple_group_id');
    }
}
