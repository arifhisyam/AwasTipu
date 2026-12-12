<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminStatsService;
use Illuminate\Http\JsonResponse;

class StatsController extends Controller
{
    /** GET /api/admin/stats */
    public function __invoke(AdminStatsService $stats): JsonResponse
    {
        return response()->json(['data' => $stats->summary()]);
    }
}
