<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthCheckController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::connection()->select('SELECT 1');

            return response()
                ->json([
                    'status' => 'ok',
                    'app' => config('app.name', 'TapLoop'),
                    'database' => 'connected',
                ], 200)
                ->header('Cache-Control', 'no-store, private');
        } catch (Throwable) {
            return response()
                ->json([
                    'status' => 'degraded',
                    'app' => config('app.name', 'TapLoop'),
                    'database' => 'unavailable',
                ], 503)
                ->header('Cache-Control', 'no-store, private');
        }
    }
}
