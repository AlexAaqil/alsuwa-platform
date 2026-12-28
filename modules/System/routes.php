<?php

use Illuminate\Support\Facades\Route;
use Modules\System\Http\Controllers\SettingsController;
use Modules\System\Http\Controllers\DashboardController;
use Modules\System\Http\Controllers\ReportController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports');

    Route::prefix('settings')
        ->name('settings.')
        ->group(function () {
            Route::get('/', [SettingsController::class, 'index'])->name('index');
            Route::put('/', [SettingsController::class, 'update'])->name('update');
        });
});