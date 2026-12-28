<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\Staff\AdminController;
use App\Http\Controllers\Staff\ClaimController;
use App\Http\Controllers\Staff\DashboardController;
use App\Http\Controllers\Staff\ItemController;
use App\Http\Controllers\Staff\MatchController;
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

Route::get('panduan', [GuideController::class, 'index'])->name('guide');

Route::middleware('guest')->group(function () {
    Route::get('masuk', [AuthController::class, 'form'])->name('login');
    Route::post('masuk', [AuthController::class, 'login'])->middleware('throttle:masuk')->name('login.store');
});
Route::post('keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:satpam,admin'])->prefix('petugas')->name('staff.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('token', [ItemController::class, 'findToken'])->name('token');
    Route::get('barang', [ItemController::class, 'index'])->name('items');
    Route::get('barang/{item}', [ItemController::class, 'show'])->name('item');
    Route::patch('barang/{item}/terima', [ItemController::class, 'receive'])->name('receive');
    Route::patch('barang/{item}/batal', [ItemController::class, 'reject'])->name('reject');
    Route::get('pencocokan', [MatchController::class, 'index'])->name('matches');
    Route::get('pencocokan/{match}', [MatchController::class, 'show'])->name('match');
    Route::post('pencocokan/{match}', [MatchController::class, 'review'])->name('match.review');
    Route::get('klaim', [ClaimController::class, 'index'])->name('claims');
    Route::get('klaim/{claim}', [ClaimController::class, 'show'])->name('claim');
    Route::post('klaim/{claim}/putuskan', [ClaimController::class, 'verify'])->name('claim.verify');
    Route::post('klaim/{claim}/batal', [ClaimController::class, 'cancel'])->name('claim.cancel');
    Route::post('klaim/{claim}/serah-terima', [ClaimController::class, 'handover'])->name('claim.handover');
    Route::get('klaim/{claim}/berita-acara', [ClaimController::class, 'receipt'])->name('claim.receipt');
    Route::get('klaim/{claim}/foto', [ClaimController::class, 'photo'])->middleware('signed')->name('claim.photo');
});

Route::get('pantau', [AdminController::class, 'dashboard'])->middleware(['auth', 'role:pimpinan,admin'])->name('admin.dashboard');

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('retensi', [AdminController::class, 'retention'])->name('retention');
    Route::post('retensi/{item}', [AdminController::class, 'dispose'])->name('dispose');
    Route::get('akun', [AdminController::class, 'users'])->name('users');
    Route::post('akun', [AdminController::class, 'storeUser'])->name('users.store');
    Route::patch('akun/{user}', [AdminController::class, 'toggleUser'])->name('users.toggle');
    Route::get('data', [AdminController::class, 'master'])->name('master');
    Route::patch('data/kategori/{category}', [AdminController::class, 'updateCategory'])->name('category');
    Route::get('data/pos/{dropPoint}/qr', [AdminController::class, 'qr'])->name('qr');
    Route::get('audit', [AdminController::class, 'audit'])->name('audit');
});
