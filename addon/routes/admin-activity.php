<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Admin\ActivityLogController;

Route::get('/activity', [ActivityLogController::class, 'index'])
    ->name('admin.activity.log')
    ->middleware('admin.permission:admin.activity.view');
