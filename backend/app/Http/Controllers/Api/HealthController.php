<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    /**
     * Simple liveness check used by the frontend to confirm the API is reachable.
     */
    public function __invoke(): JsonResponse
    {
        $database = 'ok';

        try {
            DB::connection()->getPdo();
        } catch (Throwable) {
            $database = 'unavailable';
        }

        return response()->json([
            'status' => 'ok',
            'app' => config('app.name'),
            'database' => $database,
            'time' => now()->toIso8601String(),
        ]);
    }
}
