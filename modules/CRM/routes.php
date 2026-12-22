<?php

use Illuminate\Support\Facades\Route;
use Modules\CRM\Http\Controllers\CompanyController;
use Modules\CRM\Http\Controllers\ContactController;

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
        });
});