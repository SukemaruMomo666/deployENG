<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $connection = config('database.default');
        $dbConnected = false;
        $dbLatencyMs = null;

        try {
            $start = microtime(true);
            DB::connection()->select('SELECT 1');
            $dbLatencyMs = (int) round((microtime(true) - $start) * 1000);
            $dbConnected = true;
        } catch (\Throwable $e) {
            Log::error('Health check database ping failed', [
                'connection' => $connection,
                'error' => $e->getMessage(),
            ]);
        }

        $cacheStore = config('cache.default');
        $cacheOk = false;
        try {
            $probeKey = 'health:ping:'.getmypid();
            Cache::put($probeKey, 'ok', 10);
            $cacheOk = Cache::get($probeKey) === 'ok';
            Cache::forget($probeKey);
        } catch (\Throwable $e) {
            Log::error('Health check cache probe failed', [
                'store' => $cacheStore,
                'error' => $e->getMessage(),
            ]);
        }

        $storageWritable = is_writable(storage_path('logs')) && is_writable(storage_path('app'));

        $queueConnection = config('queue.default');
        $failedJobsCount = null;
        if ($dbConnected) {
            try {
                if (DB::getSchemaBuilder()->hasTable('failed_jobs')) {
                    $failedJobsCount = DB::table('failed_jobs')->count();
                }
            } catch (\Throwable) {
                $failedJobsCount = null;
            }
        }

        $reverbConfigured = filled(config('reverb.apps.apps.0.key'))
            && filled(config('reverb.apps.apps.0.options.host'));

        $overallOk = $dbConnected && $cacheOk && $storageWritable;

        return response()->json([
            'status' => $overallOk ? 'ok' : 'degraded',
            'app' => config('app.name', 'ENGLISH ARENA'),
            'environment' => config('app.env'),
            'database' => [
                'connection' => $connection,
                'connected' => $dbConnected,
                'latency_ms' => $dbLatencyMs,
            ],
            'cache' => [
                'store' => $cacheStore,
                'ok' => $cacheOk,
            ],
            'storage' => [
                'writable' => $storageWritable,
            ],
            'queue' => [
                'connection' => $queueConnection,
                'failed_jobs_count' => $failedJobsCount,
            ],
            'websocket' => [
                'broadcast_connection' => config('broadcasting.default'),
                'reverb_configured' => $reverbConfigured,
            ],
            'queue_connection' => $queueConnection,
            'sanctum' => class_exists(\Laravel\Sanctum\Sanctum::class),
            'socialite_google_configured' => filled(config('services.google.client_id'))
                && filled(config('services.google.client_secret')),
            'timestamp' => now()->toIso8601String(),
        ], $overallOk ? 200 : 503);
    }
}
