<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class AiGenerateQuestionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'category' => ['required', 'string', 'max:60'],
            'difficulty' => ['nullable', 'in:easy,medium,hard'],
            'learning_level' => ['nullable', 'in:beginner,elementary,intermediate,upper_intermediate,advanced'],
            'count' => ['nullable', 'integer', 'min:1', 'max:5'],
            'learning_objectives' => ['nullable', 'max:400'],
            'async' => ['nullable', 'boolean'],
        ];
    }
}
