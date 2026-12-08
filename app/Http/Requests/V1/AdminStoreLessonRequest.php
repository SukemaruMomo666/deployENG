<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class AdminStoreLessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'learning_category_id' => ['required', 'integer', 'exists:learning_categories,id'],
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'slug' => ['nullable', 'string', 'max:100', 'alpha_dash', 'unique:learning_lessons,slug'],
            'description' => ['nullable', 'string', 'max:500'],
            'difficulty' => ['required', 'in:easy,medium,hard'],
            'estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:60'],
            'xp_reward' => ['nullable', 'integer', 'min:10', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ];
    }
}
