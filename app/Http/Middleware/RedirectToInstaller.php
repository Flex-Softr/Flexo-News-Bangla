<?php

namespace App\Http\Middleware;

use App\Services\Installer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Before setup: every page leads to /install.  After setup: /install no longer exists (404),
 * so nobody can re-run the installer against a live site.
 */
class RedirectToInstaller
{
    public function handle(Request $request, Closure $next): Response
    {
        $isInstallUrl = $request->is('install', 'install/*');

        if (! Installer::isInstalled()) {
            if (! $isInstallUrl && ! $request->is('up')) {
                return redirect('/install');
            }
        } elseif ($isInstallUrl) {
            abort(404);
        }

        return $next($request);
    }
}
