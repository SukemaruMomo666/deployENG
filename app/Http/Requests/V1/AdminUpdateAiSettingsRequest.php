<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class AdminUpdateAiSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'provider' => ['sometimes', 'string', 'in:gemini,fallback'],
            'api_key' => ['nullable', 'string', 'max:512'],
            'clear_api_key' => ['sometimes', 'boolean'],
            'model' => ['sometimes', 'string', 'max:80'],
            'base_url' => ['nullable', 'url', 'max:255'],
            'temperature' => ['sometimes', 'numeric', 'min:0', 'max:1.5'],
            'enabled' => ['sometimes', 'boolean'],
            'fallback_enabled' => ['sometimes', 'boolean'],
            'prompt_version' => ['sometimes', 'string', 'max:24'],
            'system_prompt_prefix' => ['sometimes', 'string', 'min:10', 'max:600'],
            'daily_generation_limit' => ['sometimes', 'integer', 'min:1', 'max:1000'],
        ];
    }
}
