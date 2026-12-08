<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class QueueMatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'mode' => ['nullable', 'in:multiple_choice,vocabulary,timed'],
            'language_level' => ['nullable', 'in:beginner,elementary,intermediate,upper_intermediate,advanced'],
        ];
    }
}
