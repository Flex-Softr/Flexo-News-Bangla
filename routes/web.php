<?php

use App\Http\Controllers\Admin\ArticleCardController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\AdController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HomeLayoutController;
use App\Http\Controllers\Admin\PasswordController;
use App\Http\Controllers\Admin\ReorderController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VideoController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Staff routes (login + admin panel)  - group "web": session + CSRF
|--------------------------------------------------------------------------
| The public website lives in routes/public.php
*/

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [LoginController::class, 'create'])->name('login');
    Route::post('/admin/login', [LoginController::class, 'store'])->middleware('throttle:login');
});

Route::middleware(['auth', 'active'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::post('/articles/{article}/card', ArticleCardController::class)->name('articles.card');
    Route::get('/articles/{article}/preview', [ArticleController::class, 'preview'])
        ->name('articles.preview');
    Route::resource('articles', ArticleController::class)->except('show');

    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    // Newsroom management: admin + editor
    Route::middleware('role:admin,editor')->group(function () {
        Route::resource('categories', CategoryController::class)->except('show');
        Route::get('/home-layout', [HomeLayoutController::class, 'edit'])->name('home-layout.edit');
        Route::put('/home-layout', [HomeLayoutController::class, 'update'])->name('home-layout.update');

        Route::resource('videos', VideoController::class)->except('show');
        Route::resource('ads', AdController::class)->except('show');

        // Drag & drop order for categories / home blocks / videos / ads
        Route::post('/reorder/{type}', ReorderController::class)->name('reorder');
    });

    // Site-wide settings and staff accounts: admin only
    Route::middleware('role:admin')->group(function () {
        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

        Route::resource('users', UserController::class)->except('show');
    });
});
