<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $targetUser = $this->route('user') ?? $this->user();
        $profileId = $targetUser?->profile?->id;

        return [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:80'],
            'display_name' => ['sometimes', 'required', 'string', 'min:2', 'max:80'],
            'username' => [
                'sometimes',
                'nullable',
                'string',
                'min:3',
                'max:40',
                'alpha_dash',
                Rule::unique('user_profiles', 'username')->ignore($profileId),
            ],
            'bio' => ['sometimes', 'nullable', 'string', 'max:500'],
            'country_code' => ['sometimes', 'nullable', 'string', 'size:2'],
            'english_level' => ['sometimes', 'in:beginner,intermediate,advanced'],
            'cefr_level' => ['sometimes', 'in:A1,A2,B1,B2,C1,C2'],
            'learning_goals_json' => ['sometimes', 'array', 'max:8'],
            'learning_goals_json.*' => ['string', 'max:80'],
            'native_language' => ['sometimes', 'nullable', 'string', 'max:40'],
            'daily_goal_minutes' => ['sometimes', 'integer', 'min:5', 'max:180'],
            'preferred_difficulty' => ['sometimes', 'in:easy,medium,hard'],
            'sound_enabled' => ['sometimes', 'boolean'],
            'daily_reminders' => ['sometimes', 'boolean'],
            'match_alerts' => ['sometimes', 'boolean'],
            'reduced_motion' => ['sometimes', 'boolean'],
            'ui_language' => ['sometimes', 'in:id,en'],
            'locale' => ['sometimes', 'in:id,en'],
            'english_variety' => ['sometimes', 'in:us,uk,both'],
            'show_translations_default' => ['sometimes', 'boolean'],
            'immersion_mode' => ['sometimes', 'boolean'],
        ];
    }
}
