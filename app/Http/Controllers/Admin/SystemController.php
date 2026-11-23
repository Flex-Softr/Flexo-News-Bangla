<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Installer;
use App\Services\CachePruner;
use App\Services\PageCache;
use App\Services\SiteOptimizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            'optimized' => app(SiteOptimizer::class)->isOn(),
        ]);
    }

    /** After uploading a new version: bring the database up to date. Safe to press any time. */
    public function migrate(): RedirectResponse
    {
        Gate::authorize('manage-settings');

        Artisan::call('migrate', ['--force' => true]);
        app(SiteOptimizer::class)->run();   // clears the old caches, then builds fresh ones

        return back()->with('success', 'ডাটাবেস আপডেট সম্পন্ন, সাইট নতুন করে অপটিমাইজ হয়েছে।');
    }

    public function clearCache(PageCache $cache): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $cache->flush();
        app(SiteOptimizer::class)->run();

        return back()->with('success', 'ক্যাশ পরিষ্কার হয়েছে।');
    }

    /** One button for "make the site fast": config/route/view caches + expired cache cleanup. */
    public function optimize(SiteOptimizer $optimizer, CachePruner $pruner): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $result = $optimizer->run();
        $removed = $pruner->prune();

        return back()->with($result['ok'] ? 'success' : 'error', $result['message'].($removed ? " পুরোনো $removed টি ক্যাশ ফাইল মোছা হয়েছে।" : ''));
    }

    private function pendingMigrations(): int
    {
        $migrator = app('migrator');
        $files = array_keys($migrator->getMigrationFiles([database_path('migrations')]));

        return count(array_diff($files, $migrator->getRepository()->getRan()));
    }

    /** Sends a test email to the logged-in admin so the SMTP details can be checked without waiting for a real reset. */
    public function mailTest(Request $request): RedirectResponse
    {
        if (! \App\Services\MailConfig::ready()) {
            return back()->with('error', 'আগে সেটিংস → ইমেইল অংশে SMTP তথ্য দিন।');
        }

        try {
            \App\Services\MailConfig::apply();
            \Illuminate\Support\Facades\Mail::raw('এটি একটি পরীক্ষামূলক ইমেইল। এটি পেলে আপনার সাইটের ইমেইল সেটিং ঠিক আছে।', function ($m) use ($request) {
                $m->to($request->user()->email)->subject('পরীক্ষামূলক ইমেইল — '.setting('site_name'));
            });
        } catch (\Throwable $e) {
            return back()->with('error', 'ইমেইল পাঠানো যায়নি: '.\Illuminate\Support\Str::limit($e->getMessage(), 200));
        }

        return back()->with('success', $request->user()->email.' ঠিকানায় পরীক্ষামূলক ইমেইল পাঠানো হয়েছে। ইনবক্স/স্প্যাম দেখুন।');
    }
}
