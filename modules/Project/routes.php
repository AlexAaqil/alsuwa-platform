<?php

use Illuminate\Support\Facades\Route;
use Modules\Project\Http\Controllers\MilestoneController;
use Modules\Project\Http\Controllers\ProjectController;
use Modules\Project\Http\Controllers\TaskController;
use Modules\Project\Http\Controllers\TimeLogController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::prefix('projects')
        ->name('projects.')
        ->group(function () {
            // Projects
            Route::get('/', [ProjectController::class, 'index'])->name('index');
            Route::get('/create', [ProjectController::class, 'create'])->name('create');
            Route::post('/', [ProjectController::class, 'store'])->name('store');

            Route::prefix('{project:uuid}')
                ->group(function () {
                    Route::get('/', [ProjectController::class, 'show'])->name('show');
                    Route::get('/edit', [ProjectController::class, 'edit'])->name('edit');
                    Route::put('/', [ProjectController::class, 'update'])->name('update');
                    Route::delete('/', [ProjectController::class, 'destroy'])->name('destroy');
                    Route::patch('/toggle-active', [ProjectController::class, 'toggleActive'])->name('toggle-active');
                    Route::patch('/status', [ProjectController::class, 'updateStatus'])->name('update-status');

                    // Milestones
                    Route::prefix('milestones')
                        ->name('milestones.')
                        ->group(function () {
                            Route::get('/create', [MilestoneController::class, 'create'])->name('create');
                            Route::post('/', [MilestoneController::class, 'store'])->name('store');
                            Route::get('/{milestone:uuid}/edit', [MilestoneController::class, 'edit'])->name('edit');
                            Route::put('/{milestone:uuid}', [MilestoneController::class, 'update'])->name('update');
                            Route::delete('/{milestone:uuid}', [MilestoneController::class, 'destroy'])->name('destroy');
                            Route::patch('/{milestone:uuid}/toggle-complete', [MilestoneController::class, 'toggleComplete'])->name('toggle-complete');
                        });

                    // Tasks
                    Route::prefix('tasks')
                        ->name('tasks.')
                        ->group(function () {
                            Route::get('/create', [TaskController::class, 'create'])->name('create');
                            Route::post('/', [TaskController::class, 'store'])->name('store');
                            Route::get('/{task:uuid}/edit', [TaskController::class, 'edit'])->name('edit');
                            Route::put('/{task:uuid}', [TaskController::class, 'update'])->name('update');
                            Route::delete('/{task:uuid}', [TaskController::class, 'destroy'])->name('destroy');
                            Route::patch('/{task:uuid}/status', [TaskController::class, 'updateStatus'])->name('update-status');
                        });

                    // Time logs
                    Route::prefix('time-logs')
                        ->name('time-logs.')
                        ->group(function () {
                            Route::post('/', [TimeLogController::class, 'store'])->name('store');
                            Route::put('/{timeLog:uuid}', [TimeLogController::class, 'update'])->name('update');
                            Route::delete('/{timeLog:uuid}', [TimeLogController::class, 'destroy'])->name('destroy');
                        });
                });
        });
});