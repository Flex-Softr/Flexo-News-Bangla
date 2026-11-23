<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * Turns on Laravel's "production caches" (config, routes, views).
 *
 * Without them every single request re-reads ~15 config files, re-builds the
 * route table and may re-compile Blade, which costs CPU on a shared host.
 * Run it after install, after an update, or after editing .env by hand.
 *
 * Safe by design: any failure just leaves the site running un-cached.
 */
class SiteOptimizer
{
    /** @var list<string> */
    private const COMMANDS = ['config:cache', 'route:cache', 'view:cache'];

    public function isOn(): bool
    {
        return is_file(base_path('bootstrap/cache/config.php')) && is_file(base_path('bootstrap/cache/routes-v7.php'));
    }

    /** Clear the framework caches, then build them again. @return array{ok: bool, message: string} */
    public function run(): array
    {
        // Caching config inside the test-suite would leak into every other test.
        if (app()->runningUnitTests()) {
            return ['ok' => true, 'message' => 'skipped in tests'];
        }

        try {
            Artisan::call('optimize:clear');
            foreach (self::COMMANDS as $command) {
                Artisan::call($command);
            }

            return ['ok' => true, 'message' => 'সাইট অপটিমাইজ হয়েছে।'];
        } catch (Throwable $e) {
            // leave things un-cached rather than half-cached
            try {
                Artisan::call('optimize:clear');
            } catch (Throwable) {
            }

            return ['ok' => false, 'message' => 'অপটিমাইজ করা যায়নি (সাইট স্বাভাবিক চলবে): '.$e->getMessage()];
        }
    }
}
