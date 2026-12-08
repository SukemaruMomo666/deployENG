<?php

namespace App\Services\Ai;

use App\Models\AiGenerationLog;
use App\Models\AiSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiClient
{
    public function resolveApiKey(): string
    {
        $setting = AiSetting::first();
        $dbKey = $setting?->getDecryptedApiKey();
        if (filled($dbKey)) {
            return (string) $dbKey;
        }

        return trim((string) config('services.gemini.api_key'));
    }

    public function apiKeySource(): string
    {
        $setting = AiSetting::first();
        if (filled($setting?->getDecryptedApiKey())) {
            return 'database';
        }
        if (filled(config('services.gemini.api_key'))) {
            return 'env';
        }

        return 'none';
    }

    public function resolveBaseUrl(): string
    {
        $setting = AiSetting::first();
        $base = $setting?->base_url ?: (string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta');

        return rtrim($base, '/');
    }

    public function isConfigured(): bool
    {
        $setting = AiSetting::first();
        $enabled = $setting ? $setting->enabled : true;

        return $enabled && filled($this->resolveApiKey());
    }

    public function currentModel(): string
    {
        $setting = AiSetting::first();

        return $setting?->model ?: (string) config('ai.gemini.default_model', config('services.gemini.model', 'gemini-2.0-flash'));
    }

    public function currentPrefix(): string
    {
        $setting = AiSetting::first();

        return $setting?->system_prompt_prefix ?: 'You are Arlo, an encouraging English learning coach.';
    }

    public function currentTemperature(float $default = 0.45): float
    {
        $setting = AiSetting::first();

        return $setting ? (float) $setting->temperature : $default;
    }

    public function testConnection(?string $overrideKey = null, ?string $overrideModel = null, ?string $overrideBaseUrl = null): array
    {
        $startedAt = microtime(true);
        $apiKey = filled($overrideKey) ? trim($overrideKey) : $this->resolveApiKey();
        $model = filled($overrideModel) ? trim($overrideModel) : $this->currentModel();
        $baseUrl = filled($overrideBaseUrl) ? rtrim(trim($overrideBaseUrl), '/') : $this->resolveBaseUrl();

        if ($apiKey === '') {
            return [
                'ok' => false,
                'status' => 'unconfigured',
                'http_status' => null,
                'latency_ms' => 0,
                'model' => $model,
                'message' => 'API Key belum diisi di Admin Panel maupun .env server.',
            ];
        }

        try {
            $response = Http::timeout(10)
                ->acceptJson()
                ->post(
                    "{$baseUrl}/models/{$model}:generateContent?key={$apiKey}",
                    [
                        'contents' => [
                            ['parts' => [['text' => 'Reply strictly with JSON: {"ok": true, "greeting": "ready"}']]],
                        ],
                        'generationConfig' => [
                            'temperature' => 0.1,
                            'responseMimeType' => 'application/json',
                        ],
                    ]
                );

            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'status' => 'connected',
                    'http_status' => $response->status(),
                    'latency_ms' => $latencyMs,
                    'model' => $model,
                    'message' => "Terhubung ke Gemini ({$model}) dalam {$latencyMs} ms.",
                ];
            }

            $errMsg = (string) (data_get($response->json(), 'error.message') ?? "HTTP {$response->status()}");

            return [
                'ok' => false,
                'status' => 'failed',
                'http_status' => $response->status(),
                'latency_ms' => $latencyMs,
                'model' => $model,
                'message' => $this->sanitizeError($errMsg, $apiKey),
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'status' => 'failed',
                'http_status' => null,
                'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'model' => $model,
                'message' => $this->sanitizeError($e->getMessage(), $apiKey),
            ];
        }
    }

    public function requestJson(
        string $feature,
        string $prompt,
        array $requestPayload = [],
        ?float $temperature = null,
        ?int $userId = null,
        bool $useCache = true
    ): array {
        $startedAt = microtime(true);
        $model = $this->currentModel();
        $apiKey = $this->resolveApiKey();
        $promptHash = hash('sha256', "{$model}|{$prompt}");
        $cacheKey = "ai:gemini:{$feature}:{$promptHash}";

        if ($useCache && Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return array_merge($cached, ['cached' => true]);
            }
        }

        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'status' => 'unconfigured',
                'model' => $model,
                'prompt_hash' => $promptHash,
                'data' => null,
                'tokens_used' => 0,
                'error' => null,
            ];
        }

        $baseUrl = $this->resolveBaseUrl();
        $timeout = (int) config('ai.gemini.timeout_seconds', 12);
        $maxRetries = max(0, (int) config('ai.gemini.max_retries', 2));
        $backoffMs = max(0, (int) config('ai.gemini.retry_backoff_ms', 200));
        $temp = $temperature ?? $this->currentTemperature();

        $lastError = null;
        $tokensUsed = 0;

        for ($attempt = 0; $attempt <= $maxRetries; $attempt++) {
            if ($attempt > 0 && $backoffMs > 0) {
                usleep($backoffMs * $attempt * 1000);
            }

            try {
                $response = Http::timeout($timeout)
                    ->acceptJson()
                    ->post(
                        "{$baseUrl}/models/{$model}:generateContent?key={$apiKey}",
                        [
                            'contents' => [
                                ['parts' => [['text' => $prompt]]],
                            ],
                            'generationConfig' => [
                                'temperature' => $temp,
                                'responseMimeType' => 'application/json',
                            ],
                        ]
                    );

                $tokensUsed = $this->extractTokenCount($response->json() ?? []);

                if ($response->successful()) {
                    $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
                    $decoded = is_string($text) ? json_decode($text, true) : null;

                    if (is_array($decoded)) {
                        $result = [
                            'ok' => true,
                            'status' => 'success',
                            'model' => $model,
                            'prompt_hash' => $promptHash,
                            'data' => $decoded,
                            'tokens_used' => $tokensUsed,
                            'cached' => false,
                            'error' => null,
                        ];

                        if ($useCache) {
                            Cache::put($cacheKey, $result, (int) config('ai.gemini.cache_ttl_seconds', 600));
                        }

                        return $result;
                    }

                    $lastError = 'Gemini returned malformed or non-JSON text payload.';
                    break;
                }

                $status = $response->status();
                $lastError = "Gemini HTTP {$status}";
                if (! in_array($status, [429, 500, 502, 503, 504], true)) {
                    break;
                }
            } catch (\Throwable $e) {
                $lastError = $this->sanitizeError($e->getMessage(), $apiKey);
            }
        }

        $this->logEvent(
            userId: $userId ?? Auth::id(),
            model: $model,
            feature: $feature,
            promptHash: $promptHash,
            requestPayload: $requestPayload,
            responseSummary: ['attempts' => min($attempt + 1, $maxRetries + 1)],
            status: 'failed',
            startedAt: $startedAt,
            tokensUsed: $tokensUsed,
            errorMessage: $lastError
        );

        return [
            'ok' => false,
            'status' => 'failed',
            'model' => $model,
            'prompt_hash' => $promptHash,
            'data' => null,
            'tokens_used' => $tokensUsed,
            'cached' => false,
            'error' => $lastError,
        ];
    }

    public function logEvent(
        ?int $userId,
        string $model,
        string $feature,
        string $promptHash,
        array $requestPayload,
        array $responseSummary,
        string $status,
        float $startedAt,
        int $tokensUsed = 0,
        ?string $errorMessage = null
    ): void {
        try {
            $apiKey = $this->resolveApiKey();
            AiGenerationLog::create([
                'user_id' => $userId,
                'provider' => 'gemini',
                'model' => $model,
                'feature' => $feature,
                'prompt_hash' => $promptHash,
                'request_payload_json' => $requestPayload,
                'response_summary_json' => $responseSummary,
                'status' => $status,
                'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'tokens_used' => $tokensUsed,
                'error_message' => $errorMessage ? $this->sanitizeError($errorMessage, $apiKey) : null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to persist ai_generation_logs row', ['error' => $e->getMessage()]);
        }
    }

    private function extractTokenCount(array $json): int
    {
        $total = data_get($json, 'usageMetadata.totalTokenCount');
        if (is_numeric($total)) {
            return (int) $total;
        }

        $prompt = (int) data_get($json, 'usageMetadata.promptTokenCount', 0);
        $candidates = (int) data_get($json, 'usageMetadata.candidatesTokenCount', 0);

        return $prompt + $candidates;
    }

    private function sanitizeError(string $message, string $apiKey): string
    {
        $clean = $apiKey !== '' ? str_replace($apiKey, '[REDACTED]', $message) : $message;

        return preg_replace('/key=[^&\s]+/i', 'key=[REDACTED]', $clean) ?? $clean;
    }
}
