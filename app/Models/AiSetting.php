<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class AiSetting extends Model
{
    protected $fillable = [
        'provider',
        'api_key_encrypted',
        'model',
        'base_url',
        'temperature',
        'enabled',
        'fallback_enabled',
        'prompt_version',
        'system_prompt_prefix',
        'daily_generation_limit',
    ];

    protected $hidden = [
        'api_key_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'temperature' => 'float',
            'enabled' => 'boolean',
            'fallback_enabled' => 'boolean',
        ];
    }

    public function getDecryptedApiKey(): ?string
    {
        if (! $this->api_key_encrypted) {
            return null;
        }

        try {
            $decrypted = Crypt::decryptString($this->api_key_encrypted);

            return trim($decrypted) !== '' ? trim($decrypted) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function getMaskedApiKey(): ?string
    {
        $key = $this->getDecryptedApiKey();
        if (! $key) {
            return null;
        }

        if (strlen($key) >= 10) {
            return substr($key, 0, 6).'••••••'.substr($key, -4);
        }

        return '••••••';
    }
}
