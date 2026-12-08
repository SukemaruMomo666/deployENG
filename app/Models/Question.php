<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Question extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'learning_category_id',
        'learning_lesson_id',
        'schema_version',
        'mode',
        'difficulty',
        'language_level',
        'cefr_level',
        'prompt',
        'context_sentence',
        'options_json',
        'correct_answer_json',
        'explanation',
        'indonesian_translation',
        'indonesian_explanation',
        'natural_alternatives_json',
        'english_variety',
        'register_level',
        'learning_objective',
        'time_limit_seconds',
        'xp_reward',
        'audio_text',
        'media_url',
        'media_type',
        'source',
        'is_approved',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'options_json' => 'array',
            'correct_answer_json' => 'array',
            'natural_alternatives_json' => 'array',
            'is_approved' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function learningCategory(): BelongsTo
    {
        return $this->belongsTo(LearningCategory::class);
    }

    public function learningLesson(): BelongsTo
    {
        return $this->belongsTo(LearningLesson::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('sort_order');
    }

    public function tags(): HasMany
    {
        return $this->hasMany(QuestionTag::class);
    }

    public function learningAttempts(): HasMany
    {
        return $this->hasMany(LearningAttempt::class);
    }

    public function toPublicPayload(): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'category' => $this->relationLoaded('category') && $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
                'color_hex' => $this->category->color_hex,
                'soft_hex' => $this->category->soft_hex,
            ] : null,
            'mode' => $this->mode,
            'difficulty' => $this->difficulty,
            'prompt' => $this->prompt,
            'context_sentence' => $this->context_sentence,
            'options' => $this->options_json ?? [],
            'audio_text' => $this->audio_text,
            'media_url' => $this->media_url,
            'media_type' => $this->media_type,
            'schema_version' => $this->schema_version ?? '1.0',
            'language_level' => $this->language_level ?? 'intermediate',
            'cefr_level' => $this->cefr_level ?? match ($this->language_level) {
                'beginner' => 'A1',
                'elementary' => 'A2',
                'upper_intermediate' => 'B2',
                'advanced' => 'C1',
                default => 'B1',
            },
            'indonesian_translation' => $this->indonesian_translation,
            'english_variety' => $this->english_variety ?? 'both',
            'register_level' => $this->register_level ?? 'neutral',
            'learning_objective' => $this->learning_objective,
            'time_limit_seconds' => (int) ($this->time_limit_seconds ?? 30),
            'xp_reward' => (int) ($this->xp_reward ?? 20),
            'source' => $this->source,
        ];
    }
}
