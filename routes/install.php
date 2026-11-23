<?php

use App\Http\Controllers\InstallController;
use Illuminate\Support\Facades\Route;

/*
| First-run setup. Group "install": no session / cookies / CSRF, because before setup there is
| no APP_KEY and no database. The installer locks itself when finished (see Installer::isInstalled).
*/
Route::get('/install', [InstallController::class, 'show'])->name('install');
Route::post('/install/test-db', [InstallController::class, 'testDatabase'])->name('install.test-db');
Route::post('/install', [InstallController::class, 'store'])->name('install.store');
