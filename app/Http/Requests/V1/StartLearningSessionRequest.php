<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StartLearningSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'mode' => ['required', 'in:mixed,multiple_choice,true_false,fill_blank,grammar_correction,vocabulary_matching,sentence_arrangement,listening,speaking,vocabulary,timed'],
            'category_slug' => ['nullable', 'string', 'max:80'],
            'lesson_id' => ['nullable', 'integer', 'exists:learning_lessons,id'],
            'difficulty' => ['nullable', 'in:easy,medium,hard,beginner,elementary,intermediate,upper_intermediate,advanced,all'],
            'language_level' => ['nullable', 'in:beginner,elementary,intermediate,upper_intermediate,advanced,all'],
            'count' => ['nullable', 'integer', 'min:1', 'max:15'],
            'include_listening' => ['nullable', 'boolean'],
            'include_speaking' => ['nullable', 'boolean'],
        ];
    }
}
