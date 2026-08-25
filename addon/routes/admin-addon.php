<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Admin\AddonController;

Route::get('/addon', [AddonController::class, 'index'])
    ->name('admin.addon.index')
    ->middleware('admin.permission:admin.addon.view');

Route::post('/addon/update', [AddonController::class, 'update'])
    ->name('admin.addon.update')
    ->middleware('admin.permission:admin.addon.update');
