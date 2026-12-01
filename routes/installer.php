<?php

use App\Http\Controllers\InstallerController;
use Illuminate\Support\Facades\Route;

Route::get('/install', [InstallerController::class, 'create'])->name('installer.create');
Route::post('/install', [InstallerController::class, 'store'])->name('installer.store');
