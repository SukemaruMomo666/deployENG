<?php

return [
    'gemini' => [
        'timeout_seconds' => (int) env('GEMINI_TIMEOUT_SECONDS', 12),
        'max_retries' => (int) env('GEMINI_MAX_RETRIES', 2),
        'retry_backoff_ms' => (int) env('GEMINI_RETRY_BACKOFF_MS', 200),
        'cache_ttl_seconds' => (int) env('GEMINI_CACHE_TTL_SECONDS', 600),
        'default_model' => env('GEMINI_MODEL', 'gemini-2.0-flash'),
        'prompt_version' => 'v1.0',
    ],
];
