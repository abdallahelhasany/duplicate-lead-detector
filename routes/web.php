<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClusterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\PairController;
use App\Http\Controllers\ScanController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/clusters', [ClusterController::class, 'index'])->name('clusters.index');

    Route::get('/pairs', [PairController::class, 'index'])->name('pairs.index');
    Route::get('/pairs/{pair}', [PairController::class, 'show'])->name('pairs.show');
    Route::post('/pairs/{pair}/merge', [PairController::class, 'merge'])->name('pairs.merge');
    Route::post('/pairs/{pair}/reject', [PairController::class, 'reject'])->name('pairs.reject');

    Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
    Route::get('/leads/{lead}', [LeadController::class, 'show'])->name('leads.show');

    Route::get('/scan', [ScanController::class, 'create'])->name('scan.create');
    Route::post('/scan', [ScanController::class, 'store'])->name('scan.store');
    Route::post('/scan/rescan', [ScanController::class, 'rescan'])->name('scan.rescan');
    Route::get('/scan/{run}', [ScanController::class, 'show'])->name('scan.show');

    Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
});
