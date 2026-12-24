<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'index'])->name('catalog');
Route::get('barang/{item}', [CatalogController::class, 'show'])->name('item.show');
Route::get('barang/{item}/klaim', [CatalogController::class, 'claim'])->name('claim.create');
Route::get('pos/{token}', [CatalogController::class, 'dropPoint'])->name('pos.show');

Route::view('lapor', 'public.report')->name('report');
Route::get('lapor/temuan', [ReportController::class, 'found'])->name('found.create');
Route::get('lapor/hilang', [ReportController::class, 'lost'])->name('lost.create');
Route::get('lapor/selesai', [ReportController::class, 'done'])->name('report.done');
Route::middleware('throttle:laporan')->group(function () {
    Route::post('lapor/temuan', [ReportController::class, 'storeFound'])->name('found.store');
    Route::post('lapor/hilang', [ReportController::class, 'storeLost'])->name('lost.store');
    Route::post('barang/{item}/klaim', [ReportController::class, 'storeClaim'])->name('claim.store');
});

Route::get('tiket', [TicketController::class, 'form'])->name('ticket');
Route::post('tiket', [TicketController::class, 'open'])->middleware('throttle:tiket')->name('ticket.open');
Route::get('tiket/{code}', [TicketController::class, 'show'])->name('ticket.show');

Route::middleware('guest')->group(function () {
    Route::get('masuk', [AuthController::class, 'form'])->name('login');
    Route::post('masuk', [AuthController::class, 'login'])->middleware('throttle:masuk')->name('login.store');
});
Route::post('keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
