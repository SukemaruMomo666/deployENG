<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class AdminUpdateQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'learning_category_id' => ['sometimes', 'integer', 'exists:learning_categories,id'],
            'learning_lesson_id' => ['nullable', 'integer', 'exists:learning_lessons,id'],
            'mode' => [
                'sometimes',
                'in:multiple_choice,true_false,fill_blank,grammar_correction,vocabulary,vocabulary_matching,sentence_arrangement,listening,speaking,timed',
            ],
            'difficulty' => ['sometimes', 'in:easy,medium,hard'],
            'language_level' => ['nullable', 'in:beginner,elementary,intermediate,upper_intermediate,advanced'],
            'prompt' => ['sometimes', 'string', 'min:5', 'max:500'],
            'context_sentence' => ['nullable', 'string', 'max:400'],
            'explanation' => ['sometimes', 'string', 'min:4', 'max:600'],
            'learning_objective' => ['nullable', 'string', 'max:255'],
            'audio_text' => ['nullable', 'string', 'max:400'],
            'media_url' => ['nullable', 'string', 'max:500'],
            'time_limit_seconds' => ['nullable', 'integer', 'min:10', 'max:300'],
            'xp_reward' => ['nullable', 'integer', 'min:5', 'max:200'],
            'is_approved' => ['sometimes', 'boolean'],
            'options' => ['sometimes', 'array', 'min:2', 'max:6'],
            'options.*.label' => ['required_with:options', 'string', 'max:255'],
            'options.*.is_correct' => ['required_with:options', 'boolean'],
            'tags' => ['nullable', 'array', 'max:8'],
            'tags.*' => ['string', 'max:40'],
        ];
    }
}
