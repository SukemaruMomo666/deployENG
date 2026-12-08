<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_reports_ok_database_and_sanctum_status(): void
    {
        Config::set('services.gemini.api_key', 'SECRET_GEMINI_TEST_DO_NOT_LEAK');
        Config::set('reverb.apps.apps.0.secret', 'SECRET_REVERB_TEST_DO_NOT_LEAK');

        $response = $this->getJson('/api/health');

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('database.connected', true)
            ->assertJsonPath('cache.ok', true)
            ->assertJsonPath('storage.writable', true)
            ->assertJsonPath('sanctum', true)
            ->assertJsonStructure([
                'status',
                'app',
                'environment',
                'database' => ['connection', 'connected', 'latency_ms'],
                'cache' => ['store', 'ok'],
                'storage' => ['writable'],
                'queue' => ['connection', 'failed_jobs_count'],
                'websocket' => ['broadcast_connection', 'reverb_configured'],
                'queue_connection',
                'sanctum',
                'socialite_google_configured',
                'timestamp',
            ]);

        $body = $response->getContent();
        $this->assertStringNotContainsString('SECRET_GEMINI_TEST_DO_NOT_LEAK', $body);
        $this->assertStringNotContainsString('SECRET_REVERB_TEST_DO_NOT_LEAK', $body);
    }
}
