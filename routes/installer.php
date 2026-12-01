<?php

use App\Http\Controllers\InstallerController;
use Illuminate\Support\Facades\Route;

Route::get('/install', [InstallerController::class, 'create'])
    ->middleware('throttle:10,1')
    ->name('installer.create');
Route::post('/install', [InstallerController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('installer.store');
