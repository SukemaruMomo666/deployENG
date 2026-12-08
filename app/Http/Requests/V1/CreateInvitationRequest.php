<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class CreateInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'invitee_id' => ['nullable', 'integer', 'exists:users,id'],
            'mode' => ['nullable', 'in:multiple_choice,vocabulary,timed'],
            'friendly_bet_note' => ['nullable', 'string', 'max:180'],
            'expires_in_minutes' => ['nullable', 'integer', 'min:1', 'max:60'],
        ];
    }
}
