<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CalculationController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\InmateController;
use Illuminate\Support\Facades\Route;

// API Routes (Session-based stateful auth + CSRF protection)
Route::prefix('api')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    Route::middleware(['auth', 'role:super_admin,admin,petugas'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/change-password', [AuthController::class, 'changePassword']);

        Route::get('/dashboard', [DashboardController::class, 'index']);

        // Data Warga Binaan (CRUD + Export)
        Route::get('/inmates/export/excel', [ExportController::class, 'inmatesExcel']);
        Route::apiResource('inmates', InmateController::class);

        // Mesin Perhitungan TELERAM & Riwayat
        Route::post('/calculations/preview', [CalculationController::class, 'preview']);
        Route::get('/calculations/teleram-grid', [CalculationController::class, 'teleramGrid']);
        Route::get('/calculations', [CalculationController::class, 'index']);
        Route::post('/calculations', [CalculationController::class, 'store']);
        Route::get('/calculations/{calculation}', [CalculationController::class, 'show']);
        Route::post('/calculations/{calculation}/verify', [CalculationController::class, 'verify']);

        // Export Dokumen PDF & Excel
        Route::get('/calculations/{calculation}/export/pdf', [ExportController::class, 'calculationPdf']);
        Route::get('/calculations/{calculation}/export/formulir-pdf', [ExportController::class, 'formulirPdf']);
        Route::get('/calculations/{calculation}/export/excel', [ExportController::class, 'calculationExcel']);

        // Pengaturan umum (dapat dibaca petugas)
        Route::get('/settings', [AdminController::class, 'settings']);

        // Administrator & Super Administrator routes
        Route::middleware(['role:super_admin,admin'])->prefix('admin')->group(function () {
            Route::get('/users', [AdminController::class, 'users']);
            Route::post('/users', [AdminController::class, 'storeUser']);
            Route::put('/users/{user}', [AdminController::class, 'updateUser']);
            Route::get('/audit-logs', [AdminController::class, 'auditLogs']);
            Route::put('/settings', [AdminController::class, 'updateSettings']);
            Route::get('/backup', [AdminController::class, 'backup']);
        });
    });
});

// SPA Entry Point
Route::get('/{any?}', function () {
    return view('app');
})->where('any', '^(?!api).*$');
