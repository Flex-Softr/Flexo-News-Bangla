<?php

use App\Http\Middleware\CachePublicPages;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\RedirectToInstaller;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // Staff area: login + admin panel. Uses the full "web" group (session, CSRF).
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Public site: a SEPARATE "public" group without session / cookies / CSRF,
        // so pages are identical for everybody and can be cached by us + Cloudflare.
        then: function () {
            Route::middleware('public')->group(base_path('routes/public.php'));
            // First-run setup wizard: no session/CSRF (nothing exists before setup); locks itself afterwards.
            Route::middleware(SecurityHeaders::class)->group(base_path('routes/install.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Runs first on every request: sends visitors to /install until setup is finished.
        $middleware->prepend(RedirectToInstaller::class);

        $middleware->group('public', [
            SecurityHeaders::class,
            CachePublicPages::class,
            // Needed for {category:slug} / {tag:slug} model binding (the "web" group has it, this group must too).
            SubstituteBindings::class,
        ]);

        $middleware->appendToGroup('web', SecurityHeaders::class);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'active' => EnsureUserIsActive::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // New code uploaded but its database update not run yet: show a calm "updating" page, not a scary 500.
        $exceptions->render(function (\Throwable $e, Request $request) {
            if ($request->expectsJson() || ! \App\Support\SchemaError::matches($e)) {
                return null;
            }
            report($e);

            return response()->view('errors.schema', [], 503, ['Retry-After' => 120]);
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
