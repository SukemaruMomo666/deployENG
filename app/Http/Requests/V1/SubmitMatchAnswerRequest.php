<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class SubmitMatchAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'round_number' => ['required', 'integer', 'min:1', 'max:20'],
            'answer' => ['nullable'],
            'timed_out' => ['nullable', 'boolean'],
            'response_time_ms' => ['nullable', 'integer', 'min:0', 'max:60000'],
        ];
    }
}
