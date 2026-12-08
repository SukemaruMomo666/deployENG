<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class AiFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'sentence' => ['required', 'string', 'min:3', 'max:400'],
            'target_word' => ['nullable', 'string', 'max:60'],
            'learning_level' => ['nullable', 'in:beginner,elementary,intermediate,upper_intermediate,advanced'],
        ];
    }
}
