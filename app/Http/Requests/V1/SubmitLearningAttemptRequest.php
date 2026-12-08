<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class SubmitLearningAttemptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'answer' => ['required_unless:timed_out,true', 'nullable'],
            'timed_out' => ['nullable', 'boolean'],
            'response_time_ms' => ['nullable', 'integer', 'min:0', 'max:180000'],
        ];
    }
}
