<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

final class HealthController
{
    public function live(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'service' => 'apnaexim',
            'timestamp' => now('UTC')->toIso8601String(),
        ]);
    }

    public function ready(): JsonResponse
    {
        $checks = [
            'database' => 'ok',
            'redis' => 'ok',
        ];
        $healthy = true;

        try {
            DB::select('SELECT 1');
        } catch (Throwable) {
            $checks['database'] = 'unavailable';
            $healthy = false;
        }

        try {
            Redis::ping();
        } catch (Throwable) {
            $checks['redis'] = 'unavailable';
            $healthy = false;
        }

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'checks' => $checks,
            'timestamp' => now('UTC')->toIso8601String(),
        ], $healthy ? 200 : 503);
    }
}
