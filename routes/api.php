<?php

use App\Http\Controllers\Api\AdminApiController;
use App\Http\Controllers\Api\PublicApiController;
use App\Http\Controllers\Api\StaffApiController;
use Illuminate\Support\Facades\Route;

// Semua rute di bawah /api/v1. Kontrak lengkap: docs/openapi.yaml
Route::middleware('throttle:60,1')->group(function () {
    Route::get('found-items', [PublicApiController::class, 'index']);
    Route::get('found-items/{item}', [PublicApiController::class, 'show']);
    Route::get('drop-points', [PublicApiController::class, 'dropPoints']);
    Route::get('lost-reports/{report}', [PublicApiController::class, 'lostStatus']);
});

Route::middleware('throttle:laporan')->group(function () {
    Route::post('found-items', [PublicApiController::class, 'storeFound']);
    Route::post('lost-reports', [PublicApiController::class, 'storeLost']);
    Route::post('claims', [PublicApiController::class, 'storeClaim']);
});

Route::post('auth/login', [StaffApiController::class, 'login'])->middleware('throttle:masuk');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('auth/logout', [StaffApiController::class, 'logout']);

    Route::middleware('role:satpam,admin')->prefix('staff')->group(function () {
        Route::patch('found-items/{item}/receive', [StaffApiController::class, 'receive']);
        Route::get('claims', [StaffApiController::class, 'claims']);
        Route::get('claims/{claim}', [StaffApiController::class, 'claim']);
        Route::post('claims/{claim}/verify', [StaffApiController::class, 'verify']);
        Route::post('claims/{claim}/handover', [StaffApiController::class, 'handover']);
    });

    Route::get('admin/dashboard', [AdminApiController::class, 'dashboard'])->middleware('role:pimpinan,admin');

    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('retention/expiring', [AdminApiController::class, 'expiring']);
        Route::post('found-items/{item}/dispose', [AdminApiController::class, 'dispose']);
        Route::get('audit-logs', [AdminApiController::class, 'auditLogs']);
    });
});
