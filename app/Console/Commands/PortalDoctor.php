<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `php artisan portal:doctor`
 *
 * Run it after every deploy / hosting change. It checks the things that most
 * often break a Laravel site on cPanel and tells you in plain words what to fix.
 */
class PortalDoctor extends Command
{
    protected $signature = 'portal:doctor';

    protected $description = 'Check PHP, extensions, folder permissions, database and .env for common problems';

    private int $problems = 0;

    public function handle(): int
    {
        $this->components->info('Laravel Bangla News Portal - health check');

        $this->section('PHP');
        $this->check('PHP version >= 8.3 (now '.PHP_VERSION.')', version_compare(PHP_VERSION, '8.3.0', '>='),
            'cPanel > Select PHP Version (or MultiPHP Manager) > choose PHP 8.3 or newer.');

        foreach (['mbstring', 'openssl', 'pdo_mysql', 'tokenizer', 'xml', 'dom', 'libxml', 'ctype', 'json', 'fileinfo', 'gd'] as $ext) {
            $this->check("extension: $ext", extension_loaded($ext), "cPanel > Select PHP Version > Extensions > tick \"$ext\".");
        }
        $this->check('GD can write WebP images', function_exists('imagewebp'),
            'Optional. Without it photos are saved as JPEG (works, just a bit bigger).', critical: false);

        $this->section('Configuration (.env)');
        $this->check('APP_KEY is set', filled(config('app.key')), 'Run: php artisan key:generate');
        $this->check('APP_DEBUG is false in production', ! (app()->isProduction() && config('app.debug')),
            'Set APP_DEBUG=false in .env - debug mode leaks passwords and paths.');
        $this->check('APP_URL is your real domain', ! str_contains((string) config('app.url'), 'example.com') && ! str_contains((string) config('app.url'), 'localhost'),
            'Set APP_URL=https://yourdomain.com in .env (used in sitemaps and share links).', critical: false);
        $this->check('Cache driver is not "database"/"redis" without setup', in_array(config('cache.default'), ['file', 'array', 'database'], true),
            'Use CACHE_STORE=file on shared hosting.', critical: false);

        $this->section('Folders must be writable');
        foreach ([storage_path(), storage_path('framework'), storage_path('logs'), base_path('bootstrap/cache'), public_path('uploads')] as $dir) {
            $this->check(str_replace(base_path().'/', '', $dir), is_dir($dir) && is_writable($dir),
                'cPanel File Manager > right-click the folder > Change Permissions > 755 (or 775).');
        }

        $this->section('Database');
        $connected = false;
        try {
            DB::connection()->getPdo();
            $connected = true;
        } catch (\Throwable $e) {
            // message shown below
        }
        $this->check('database connection', $connected, 'Check DB_DATABASE / DB_USERNAME / DB_PASSWORD in .env (cPanel prefixes names with your username).');

        if ($connected) {
            $this->check('tables are migrated', Schema::hasTable('articles') && Schema::hasTable('categories'),
                'Run: php artisan migrate --force');
            if (Schema::hasTable('users')) {
                $this->check('an admin account exists', DB::table('users')->where('role', 'admin')->exists(),
                    'Set ADMIN_* in .env then run: php artisan db:seed --force');
            }
        }

        $this->newLine();
        if ($this->problems === 0) {
            $this->components->info('All good.');

            return self::SUCCESS;
        }

        $this->components->error("$this->problems problem(s) found - see the hints above.");

        return self::FAILURE;
    }

    private function section(string $title): void
    {
        $this->newLine();
        $this->line("<options=bold>$title</>");
    }

    private function check(string $label, bool $ok, string $hint, bool $critical = true): void
    {
        if ($ok) {
            $this->line("  <fg=green>✓</> $label");

            return;
        }

        $this->line(($critical ? '  <fg=red>✗</> ' : '  <fg=yellow>!</> ').$label);
        $this->line("      <fg=gray>→ $hint</>");

        if ($critical) {
            $this->problems++;
        }
    }
}
