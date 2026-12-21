<?php

use Illuminate\Support\Facades\Route;
use Modules\Catalogue\Http\Controllers\ProductController;
use Modules\Catalogue\Http\Controllers\ProductCategoryController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::prefix('catalogue')
        ->name('catalogue.')
        ->controller(ProductController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{product:uuid}/edit', 'edit')->name('edit');
            Route::put('/{product:uuid}', 'update')->name('update');
            Route::delete('/{product:uuid}', 'destroy')->name('destroy');
            Route::patch('/{product:uuid}/toggle-active', 'toggleActive')->name('toggle-active');
        });

    Route::prefix('catalogue/categories')
        ->name('catalogue.categories.')
        ->controller(ProductCategoryController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{category:uuid}/edit', 'edit')->name('edit');
            Route::put('/{category:uuid}', 'update')->name('update');
            Route::delete('/{category:uuid}', 'destroy')->name('destroy');
        });
});