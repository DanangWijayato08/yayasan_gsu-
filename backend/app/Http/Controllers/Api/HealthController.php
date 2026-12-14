<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;

class HealthController extends Controller
{
    public function __invoke()
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'redis' => $this->checkRedis(),
            'storage' => $this->checkStorage(),
        ];

        $allHealthy = ! in_array('fail', $checks, true);

        return response()->json([
            'status' => $allHealthy ? 'ok' : 'degraded',
            'checks' => $checks,
            'timestamp' => now()->toIso8601String(),
        ], $allHealthy ? 200 : 503);
    }

    private function checkDatabase(): string
    {
        try {
            DB::select('SELECT 1');

            return 'ok';
        } catch (\Throwable $e) {
            report($e);

            return 'fail';
        }
    }

    private function checkRedis(): string
    {
        $usesRedis = in_array('redis', [
            config('cache.default'),
            config('session.driver'),
            config('queue.default'),
        ], true);

        if (! $usesRedis) {
            return 'not_configured';
        }

        try {
            Redis::connection()->ping();

            return 'ok';
        } catch (\Throwable $e) {
            report($e);

            return 'fail';
        }
    }

    private function checkStorage(): string
    {
        try {
            $probe = '.healthcheck-'.bin2hex(random_bytes(4));
            $disk = Storage::disk('public');
            $written = $disk->put($probe, 'ok');
            $readable = $written && $disk->get($probe) === 'ok';
            $disk->delete($probe);

            return $readable ? 'ok' : 'fail';
        } catch (\Throwable $e) {
            report($e);

            return 'fail';
        }
    }
}
