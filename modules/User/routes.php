<?php

use Illuminate\Support\Facades\Route;
use Modules\User\Http\Controllers\PermissionController;
use Modules\User\Http\Controllers\RoleController;
use Modules\User\Http\Controllers\UserController;
use Modules\User\Support\Permissions;

Route::middleware('auth')->group(function () {
    Route::prefix('users')
        ->name('users.')
        ->controller(UserController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index')->middleware('can:' . Permissions::USERS_VIEW);
            Route::get('/create', 'create')->name('create')->middleware('can:' . Permissions::USERS_CREATE);
            Route::post('/', 'store')->name('store')->middleware('can:' . Permissions::USERS_CREATE);
            Route::get('/{user:uuid}/edit', 'edit')->name('edit')->middleware('can:' . Permissions::USERS_UPDATE);
            Route::put('/{user:uuid}', 'update')->name('update')->middleware('can:' . Permissions::USERS_UPDATE);
            Route::delete('/{user:uuid}', 'destroy')->name('destroy')->middleware('can:' . Permissions::USERS_DELETE);
        });

    Route::prefix('roles')
        ->name('roles.')
        ->controller(RoleController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index')->middleware('can:' . Permissions::ROLES_VIEW);
            Route::get('/create', 'create')->name('create')->middleware('can:' . Permissions::ROLES_CREATE);
            Route::post('/', 'store')->name('store')->middleware('can:' . Permissions::ROLES_CREATE);
            Route::get('/{role:uuid}/edit', 'edit')->name('edit')->middleware('can:' . Permissions::ROLES_UPDATE);
            Route::put('/{role:uuid}', 'update')->name('update')->middleware('can:' . Permissions::ROLES_UPDATE);
            Route::delete('/{role:uuid}', 'destroy')->name('destroy')->middleware('can:' . Permissions::ROLES_DELETE);
        });

    Route::prefix('permissions')
        ->name('permissions.')
        ->controller(PermissionController::class)
        ->middleware('role:super_admin')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{permission:uuid}/edit', 'edit')->name('edit');
            Route::put('/{permission:uuid}', 'update')->name('update');
            Route::delete('/{permission:uuid}', 'destroy')->name('destroy');
        });
});