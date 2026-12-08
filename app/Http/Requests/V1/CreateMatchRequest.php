<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class CreateMatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'mode' => ['nullable', 'in:multiple_choice,vocabulary,timed'],
            'opponent' => ['nullable', 'in:ai,human'],
            'friendly_bet_note' => ['nullable', 'string', 'max:180'],
        ];
    }
}
