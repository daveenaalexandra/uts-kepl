<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            // Benar-benar bertanya ke MySQL
            'database' => $this->probe('database', fn () => DB::select('select 1')),
            // Benar-benar tulis, baca ulang, lalu hapus di cache
            'cache' => $this->probe('cache', function () {
                $key = 'health:'.bin2hex(random_bytes(8));
                $val = bin2hex(random_bytes(8));
                Cache::put($key, $val, 10);
                $ok = Cache::get($key) === $val;
                Cache::forget($key);
                if (! $ok) {
                    throw new \RuntimeException('cache read-back mismatch');
                }
            }),
        ];

        $failed = array_keys(array_filter($checks, fn ($c) => $c['status'] !== 'ok'));

        return response()->json([
            'status' => $failed ? 'unhealthy' : 'healthy',
            'failed' => $failed,
            'checks' => $checks,
            'timestamp' => now()->toIso8601String(),
        ], $failed ? 503 : 200);
    }

    private function probe(string $component, callable $check): array
    {
        $start = microtime(true);
        try {
            $check();
            return ['status' => 'ok', 'latency_ms' => round((microtime(true) - $start) * 1000, 1)];
        } catch (Throwable $e) {
            Log::error('health.check_failed', [
                'actor' => 'system',
                'action' => 'health_check',
                'component' => $component,
                'reason' => class_basename($e),
            ]);
            return ['status' => 'fail', 'error' => class_basename($e)];
        }
    }
}