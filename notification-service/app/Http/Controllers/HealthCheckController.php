<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Http;

class HealthCheckController
{
    public function health(): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'redis' => $this->checkRedis(),
            'self' => true,
        ];

        $overallStatus = array_reduce($checks, function ($carry, $check) {
            return $carry && $check;
        }, true);

        return response()->json([
            'status' => $overallStatus ? 'healthy' : 'unhealthy',
            'checks' => $checks,
            'timestamp' => now()->toISOString(),
        ], $overallStatus ? 200 : 503);
    }

    public function ready(): JsonResponse
    {
        // Ready check - similar to health but can include startup-specific checks
        $isReady = $this->checkDatabase() && $this->checkRedis();

        return response()->json([
            'status' => $isReady ? 'ready' : 'not_ready',
            'timestamp' => now()->toISOString(),
        ], $isReady ? 200 : 503);
    }

    private function checkDatabase(): bool
    {
        try {
            DB::connection()->getPdo();
            return true;
        } catch (\Exception $e) {
            \Log::error('Database health check failed', ['error' => $e->getMessage()]);
            return false;
        }
    }

    private function checkRedis(): bool
    {
        try {
            Redis::ping();
            return true;
        } catch (\Exception $e) {
            \Log::error('Redis health check failed', ['error' => $e->getMessage()]);
            return false;
        }
    }
}