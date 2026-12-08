<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserCefrProgress extends Model
{
    protected $table = 'user_cefr_progress';

    protected $fillable = [
        'user_id',
        'cefr_module_id',
        'lesson_completed',
        'practice_score_pct',
        'assessment_score_pct',
        'attempts_count',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'lesson_completed' => 'boolean',
            'practice_score_pct' => 'integer',
            'assessment_score_pct' => 'integer',
            'attempts_count' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CefrModule::class, 'cefr_module_id');
    }
}
