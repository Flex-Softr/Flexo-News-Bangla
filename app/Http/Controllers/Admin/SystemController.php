<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Installer;
use App\Services\PageCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;

/** Admin -> সিস্টেম: version, health checks, and the two buttons a client needs after an update. */
class SystemController extends Controller
{
    public function index(Installer $installer)
    {
        Gate::authorize('manage-settings');

        return view('admin.system', [
            'version' => config('portal.version'),
            'checks' => $installer->requirements(),
            'pending' => $this->pendingMigrations(),
            'php' => PHP_VERSION,
        ]);
    }

    /** After uploading a new version: bring the database up to date. Safe to press any time. */
    public function migrate(): RedirectResponse
    {
        Gate::authorize('manage-settings');

        Artisan::call('migrate', ['--force' => true]);
        Artisan::call('optimize:clear');

        return back()->with('success', 'ডাটাবেস আপডেট সম্পন্ন, ক্যাশ পরিষ্কার হয়েছে।');
    }

    public function clearCache(PageCache $cache): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $cache->flush();
        Artisan::call('optimize:clear');

        return back()->with('success', 'ক্যাশ পরিষ্কার হয়েছে।');
    }

    private function pendingMigrations(): int
    {
        $migrator = app('migrator');
        $files = array_keys($migrator->getMigrationFiles([database_path('migrations')]));

        return count(array_diff($files, $migrator->getRepository()->getRan()));
    }
}
