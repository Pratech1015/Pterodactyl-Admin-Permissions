<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Admin\AdminRoleController;

Route::group(['prefix' => 'roles', 'as' => 'admin.roles.', 'middleware' => 'admin.permission:admin.roles.view'], function () {
    Route::get('/', [AdminRoleController::class, 'index'])->name('index');
    Route::get('/permissions/{id}', [AdminRoleController::class, 'getPermissions'])->name('permissions');

    Route::middleware('admin.permission:admin.addon.update')->group(function () {
        Route::post('/update-addon', [AdminRoleController::class, 'updateAddon'])->name('update.addon');
    });

    Route::middleware('admin.permission:admin.roles.create')->group(function () {
        Route::get('/create', [AdminRoleController::class, 'create'])->name('create');
        Route::post('/create', [AdminRoleController::class, 'store'])->name('store');
    });

    Route::middleware('admin.permission:admin.roles.update')->group(function () {
        Route::get('/edit/{id}', [AdminRoleController::class, 'edit'])->name('edit');
        Route::patch('/edit/{id}', [AdminRoleController::class, 'update'])->name('update');
    });

    Route::delete('/delete/{id}', [AdminRoleController::class, 'destroy'])
        ->name('delete')
        ->middleware('admin.permission:admin.roles.delete');

    Route::middleware('admin.permission:admin.roles.assign')->group(function () {
        Route::post('/assign', [AdminRoleController::class, 'assignRole'])->name('assign');
        Route::post('/remove', [AdminRoleController::class, 'removeRole'])->name('remove');
    });
});
