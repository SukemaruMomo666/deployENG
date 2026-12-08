<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BossSession extends Model
{
    protected $fillable = [
        'user_id',
        'boss_scenario_id',
        'transcript_json',
        'rubric_scores_json',
        'objectives_progress_json',
        'evaluation_summary_json',
        'badge_awarded_json',
        'turn_count',
        'max_turns',
        'total_score',
        'xp_earned',
        'time_limit_seconds',
        'started_at',
        'expires_at',
        'timed_out',
        'status',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'transcript_json' => 'array',
            'rubric_scores_json' => 'array',
            'objectives_progress_json' => 'array',
            'evaluation_summary_json' => 'array',
            'badge_awarded_json' => 'array',
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'timed_out' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(BossScenario::class, 'boss_scenario_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(BossMessage::class)->orderBy('turn_number');
    }
}
