<?php

use App\Http\Controllers\Api\Admin\EvidenceController as AdminEvidenceController;
use App\Http\Controllers\Api\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Api\Admin\StatsController as AdminStatsController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CheckController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

// Checks: public (login optional), rate-limited.
Route::post('/checks', [CheckController::class, 'store'])->middleware('throttle:checks');
Route::get('/checks/{check}', [CheckController::class, 'show'])->middleware('throttle:api');

// Authentication (Sanctum personal access tokens).
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
});

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/me/reports', [ReportController::class, 'mine']);
    Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:reports');
});

// Admin: report verification. Logged in AND role admin (Gate `admin`).
Route::prefix('admin')->middleware(['auth:sanctum', 'can:admin', 'throttle:api'])->group(function () {
    Route::get('/reports', [AdminReportController::class, 'index']);
    Route::get('/reports/{report}', [AdminReportController::class, 'show']);
    Route::patch('/reports/{report}/approve', [AdminReportController::class, 'approve']);
    Route::patch('/reports/{report}/reject', [AdminReportController::class, 'reject']);
    Route::get('/evidences/{evidence}', [AdminEvidenceController::class, 'show']);
    Route::get('/stats', AdminStatsController::class);
});
