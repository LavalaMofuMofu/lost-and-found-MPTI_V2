<?php

use App\Http\Controllers\Api\PublicApiController;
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
