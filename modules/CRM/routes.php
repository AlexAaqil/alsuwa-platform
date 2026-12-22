<?php

use Illuminate\Support\Facades\Route;
use Modules\CRM\Http\Controllers\CompanyController;
use Modules\CRM\Http\Controllers\ContactController;
use Modules\CRM\Http\Controllers\LeadController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::prefix('crm')
        ->name('crm.')
        ->group(function () {
            Route::prefix('companies')
                ->name('companies.')
                ->controller(CompanyController::class)
                ->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/create', 'create')->name('create');
                    Route::post('/', 'store')->name('store');
                    Route::patch('/{company:uuid}/toggle-active', 'toggleActive')->name('toggle-active');
                    Route::get('/{company:uuid}', 'show')->name('show');
                    Route::get('/{company:uuid}/edit', 'edit')->name('edit');
                    Route::put('/{company:uuid}', 'update')->name('update');
                    Route::delete('/{company:uuid}', 'destroy')->name('destroy');
                });

            Route::prefix('contacts')
                ->name('contacts.')
                ->controller(ContactController::class)
                ->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/create', 'create')->name('create');
                    Route::post('/', 'store')->name('store');
                    Route::patch('/{contact:uuid}/set-primary', 'setPrimary')->name('set-primary');
                    Route::get('/{contact:uuid}/edit', 'edit')->name('edit');
                    Route::put('/{contact:uuid}', 'update')->name('update');
                    Route::delete('/{contact:uuid}', 'destroy')->name('destroy');
                });
            
            Route::prefix('leads')
                ->name('leads.')
                ->controller(LeadController::class)
                ->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/create', 'create')->name('create');
                    Route::post('/', 'store')->name('store');
                    Route::get('/{lead:uuid}', 'show')->name('show');
                    Route::get('/{lead:uuid}/edit', 'edit')->name('edit');
                    Route::put('/{lead:uuid}', 'update')->name('update');
                    Route::delete('/{lead:uuid}', 'destroy')->name('destroy');
                    Route::patch('/{lead:uuid}/stage', 'updateStage')->name('update-stage');
                    Route::post('/{lead:uuid}/win', 'win')->name('win');
                    Route::post('/{lead:uuid}/lose', 'lose')->name('lose');
                    Route::post('/{lead:uuid}/reopen', 'reopen')->name('reopen');
                });
        });
});