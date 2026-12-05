<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\ArticleCardController;
use App\Http\Controllers\Admin\FontController;
use App\Http\Controllers\Admin\PhotoCardController;
use App\Http\Controllers\Admin\ThemeController;
use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\AdController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HomeLayoutController;
use App\Http\Controllers\Admin\PasswordController;
use App\Http\Controllers\Admin\ReorderController;
use App\Http\Controllers\Admin\InboxController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VideoController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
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
    Route::get('/admin/two-step', [\App\Http\Controllers\Auth\TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
    Route::post('/admin/two-step', [\App\Http\Controllers\Auth\TwoFactorChallengeController::class, 'store'])->middleware('throttle:login');

    // forgot / reset password (emailed one-hour link)
    Route::get('/admin/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/admin/forgot-password', [PasswordResetController::class, 'send'])->middleware('throttle:reset')->name('password.email');
    Route::get('/admin/reset-password/{token}', [PasswordResetController::class, 'form'])->name('password.reset');
    Route::post('/admin/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:reset')->name('password.store');
});

Route::middleware(['auth', 'active'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/analytics', AnalyticsController::class)->name('analytics');
    Route::post('/articles/{article}/card', ArticleCardController::class)->name('articles.card');
    Route::get('/articles/{article}/preview', [ArticleController::class, 'preview'])
        ->name('articles.preview');
    Route::post('/articles/bulk', [ArticleController::class, 'bulk'])->name('articles.bulk');
    Route::resource('articles', ArticleController::class)->except('show');

    // Media library: every staff member may upload and pick; policy limits who may change/delete what
    Route::get('/media', [MediaController::class, 'index'])->name('media.index');
    Route::post('/media', [MediaController::class, 'store'])->name('media.store');
    Route::post('/media/bulk-delete', [MediaController::class, 'bulkDestroy'])->name('media.bulk-delete');
    Route::get('/media/optimizable', [MediaController::class, 'optimizable'])->name('media.optimizable');
    Route::post('/media/optimize', [MediaController::class, 'optimize'])->name('media.optimize');
    Route::post('/media/sync', [MediaController::class, 'sync'])->name('media.sync');
    Route::get('/media/{media}/usage', [MediaController::class, 'usage'])->name('media.usage');
    Route::patch('/media/{media}', [MediaController::class, 'update'])->name('media.update');
    Route::delete('/media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');

    Route::get('/two-factor', [\App\Http\Controllers\Admin\TwoFactorController::class, 'show'])->name('two-factor.show');
    Route::post('/two-factor/start', [\App\Http\Controllers\Admin\TwoFactorController::class, 'start'])->name('two-factor.start');
    Route::post('/two-factor/confirm', [\App\Http\Controllers\Admin\TwoFactorController::class, 'confirm'])->name('two-factor.confirm');
    Route::post('/two-factor/disable', [\App\Http\Controllers\Admin\TwoFactorController::class, 'disable'])->name('two-factor.disable');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    // Newsroom management: admin + editor
    Route::middleware('role:admin,editor')->group(function () {
        Route::resource('categories', CategoryController::class)->except('show');
        Route::get('/sidebar', [\App\Http\Controllers\Admin\SidebarController::class, 'edit'])->name('sidebar.edit');
        Route::put('/sidebar', [\App\Http\Controllers\Admin\SidebarController::class, 'update'])->name('sidebar.update');
        Route::get('/home-layout', [HomeLayoutController::class, 'edit'])->name('home-layout.edit');
        Route::put('/home-layout', [HomeLayoutController::class, 'update'])->name('home-layout.update');

        Route::get('/menu', [MenuController::class, 'edit'])->name('menu.edit');
        Route::put('/menu', [MenuController::class, 'update'])->name('menu.update');
        Route::post('/menu/seed', [MenuController::class, 'seed'])->name('menu.seed');
        Route::get('/locations/search', [LocationController::class, 'search'])->name('locations.search');
        Route::get('/locations/import', [LocationController::class, 'importForm'])->name('locations.import');
        Route::post('/locations/import', [LocationController::class, 'import'])->name('locations.import.store');
        Route::post('/locations/import-defaults', [LocationController::class, 'importDefaults'])->name('locations.import.defaults');
        Route::get('/locations/export', [LocationController::class, 'export'])->name('locations.export');
        Route::get('/locations/sample', [LocationController::class, 'sample'])->name('locations.sample');
        Route::put('/locations/settings', [LocationController::class, 'settings'])->name('locations.settings');
        Route::resource('locations', LocationController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('/inbox', [InboxController::class, 'index'])->name('inbox.index');
        Route::get('/inbox/{submission}', [InboxController::class, 'show'])->name('inbox.show');
        Route::delete('/inbox/{submission}', [InboxController::class, 'destroy'])->name('inbox.destroy');
        Route::get('/push', [\App\Http\Controllers\Admin\PushController::class, 'index'])->name('push.index');
        Route::post('/push/register', [\App\Http\Controllers\Admin\PushController::class, 'register'])->name('push.register');
        Route::post('/push/send', [\App\Http\Controllers\Admin\PushController::class, 'send'])->name('push.send');
        Route::resource('reporters', \App\Http\Controllers\Admin\ReporterController::class)->except('show');
        Route::resource('pages', PageController::class)->except('show');
        Route::resource('videos', VideoController::class)->except('show');
        Route::resource('ads', AdController::class)->except('show');

        // Drag & drop order for categories / home blocks / videos / ads
        Route::post('/reorder/{type}', ReorderController::class)->name('reorder');
    });

    // Site-wide settings and staff accounts: admin only
    Route::middleware('role:admin')->group(function () {
        Route::get('/theme', [ThemeController::class, 'edit'])->name('theme.edit');
        Route::put('/theme', [ThemeController::class, 'update'])->name('theme.update');
        Route::get('/photo-card', [PhotoCardController::class, 'edit'])->name('photocard.edit');
        Route::put('/photo-card', [PhotoCardController::class, 'update'])->name('photocard.update');
        Route::get('/system', [SystemController::class, 'index'])->name('system');
        Route::post('/system/migrate', [SystemController::class, 'migrate'])->name('system.migrate');
        Route::post('/system/cache', [SystemController::class, 'clearCache'])->name('system.cache');
        Route::post('/system/mail-test', [SystemController::class, 'mailTest'])->name('system.mailtest');
        Route::post('/system/optimize', [SystemController::class, 'optimize'])->name('system.optimize');
        Route::get('/fonts', [FontController::class, 'index'])->name('fonts.index');
        Route::post('/fonts', [FontController::class, 'store'])->name('fonts.store');
        Route::delete('/fonts/{font}', [FontController::class, 'destroy'])->name('fonts.destroy');
        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

        Route::resource('users', UserController::class)->except('show');
    });
});
