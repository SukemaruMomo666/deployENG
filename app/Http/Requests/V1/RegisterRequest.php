<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'preferred_difficulty' => ['nullable', 'in:easy,medium,hard'],
            'english_level' => ['nullable', 'in:beginner,intermediate,advanced'],
            'native_language' => ['nullable', 'string', 'max:40'],
        ];
    }
}
