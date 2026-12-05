<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * The first-run setup ("/install") that lets a client set the site up from the browser:
 * no SSH, no Composer, no editing .env by hand.
 *
 * Order matters: the database is tested and filled FIRST, the .env file is written LAST.
 * So if anything fails, there is no .env and no lock yet, and the client can simply try again.
 */
class Installer
{
    /** @var list<string> */
    private const EXTENSIONS = ['mbstring', 'openssl', 'tokenizer', 'xml', 'dom', 'ctype', 'json', 'fileinfo', 'gd', 'pdo'];

    private static ?bool $memo = null;

    public static function lockFile(): string
    {
        return config('portal.install_lock') ?: storage_path('app/installed');
    }

    /** True once setup finished (lock file), or for sites that were set up by hand before the installer existed. */
    public static function isInstalled(): bool
    {
        $override = config('portal.installed_override');
        if ($override !== null) {
            return (bool) $override;
        }
        if (app()->runningUnitTests()) {
            return true;
        }

        return self::$memo ??= is_file(self::lockFile())
            || (is_file(app()->environmentFilePath()) && filled(config('app.key')));
    }

    /**
     * @return list<array{label: string, ok: bool, hint: string, critical: bool}>
     */
    public function requirements(): array
    {
        $rows = [];
        $add = function (string $label, bool $ok, string $hint, bool $critical = true) use (&$rows) {
            $rows[] = compact('label', 'ok', 'hint', 'critical');
        };

        $add('PHP '.PHP_VERSION.' (৮.৩ বা নতুন লাগবে)', version_compare(PHP_VERSION, '8.3.0', '>='),
            'cPanel -> MultiPHP Manager থেকে ডোমেইনের জন্য PHP 8.3 বা নতুন সিলেক্ট করুন।');

        foreach (self::EXTENSIONS as $ext) {
            $add("PHP এক্সটেনশন: $ext", extension_loaded($ext), "cPanel -> Select PHP Version -> Extensions -> \"$ext\" টিক দিন।");
        }
        $add('ডাটাবেস ড্রাইভার (pdo_mysql অথবা pdo_sqlite)', extension_loaded('pdo_mysql') || extension_loaded('pdo_sqlite'),
            'cPanel -> Select PHP Version -> Extensions -> "pdo_mysql" টিক দিন।');
        $add('WebP ছবি (ঐচ্ছিক)', function_exists('imagewebp'), 'না থাকলে ছবি JPEG হিসেবে সেভ হবে, সমস্যা নেই।', critical: false);

        $envDir = dirname(app()->environmentFilePath());
        $add('.env ফাইল তৈরির অনুমতি', is_writable($envDir) && (! is_file(app()->environmentFilePath()) || is_writable(app()->environmentFilePath())),
            'প্রজেক্টের মূল ফোল্ডারে (public_html/news-portal) লেখার অনুমতি দিন: File Manager -> Change Permissions -> 755।');

        foreach ([storage_path(), storage_path('app'), storage_path('framework'), storage_path('logs'), base_path('bootstrap/cache'), public_path('uploads')] as $dir) {
            $add('লেখার অনুমতি: '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $dir), is_dir($dir) && is_writable($dir),
                'File Manager -> ফোল্ডারে রাইট-ক্লিক -> Change Permissions -> 755 (কাজ না করলে 775)।');
        }

        return $rows;
    }

    public function requirementsMet(): bool
    {
        return collect($this->requirements())->every(fn ($r) => $r['ok'] || ! $r['critical']);
    }

    /** @param array<string, mixed> $db */
    public function testDatabase(array $db): void
    {
        $this->useConnection($db);

        try {
            DB::connection('install')->getPdo();
        } catch (Throwable $e) {
            throw new RuntimeException($this->friendlyDbError($e, $db));
        }
    }

    /**
     * Runs the whole setup. Throws RuntimeException with a Bangla message the client can act on.
     *
     * @param array<string, mixed> $data validated input (see InstallController)
     */
    public function install(array $data): void
    {
        if (! $this->requirementsMet()) {
            throw new RuntimeException('সার্ভারের প্রয়োজনীয় শর্ত পূরণ হয়নি। উপরের লাল ✗ চিহ্নিত অংশগুলো ঠিক করে পেজ রিফ্রেশ করুন।');
        }

        $db = $data['db'];
        $this->testDatabase($db);
        $previousDefault = config('database.default');

        // Before setup there is no .env, so the app still points at its built-in defaults
        // (cache store "database" on a SQLite file that does not exist). Anything cached
        // during install (settings, page-cache version) must NOT touch that, so use files.
        $previousCache = config('cache.default');
        config(['cache.default' => 'file']);
        Cache::forgetDriver($previousCache);
        Cache::forgetDriver('file');

        if (count(Schema::connection('install')->getTables()) > 0) {
            throw new RuntimeException('এই ডাটাবেসে আগে থেকেই টেবিল আছে। cPanel -> MySQL Databases থেকে একটি নতুন, ফাঁকা ডাটাবেস বানিয়ে সেটি দিন।');
        }

        try {
            config(['database.default' => 'install']);
            DB::setDefaultConnection('install');

            Artisan::call('migrate', ['--database' => 'install', '--force' => true]);
            Artisan::call('db:seed', ['--class' => CategorySeeder::class, '--force' => true]);

            User::query()->create([
                'name' => $data['admin_name'],
                'email' => $data['admin_email'],
                'username' => filled($data['admin_username'] ?? null) ? $data['admin_username'] : 'admin',
                'password' => $data['admin_password'],
                'role' => UserRole::Admin->value,
                'is_active' => true,
            ]);

            // demo content first: it sets a demo site name, which must not overwrite the client's choice
            if (! empty($data['demo'])) {
                Artisan::call('db:seed', ['--class' => DemoContentSeeder::class, '--force' => true]);
            }

            $settings = app(SettingsService::class);
            $settings->setMany(array_filter([
                'site_name' => $data['site_name'],
                'site_tagline' => $data['site_tagline'] ?? null,
            ], fn ($v) => filled($v)));
        } catch (Throwable $e) {
            // The database was empty when we started, so wiping it is safe and lets the client retry cleanly.
            try {
                Schema::connection('install')->dropAllTables();
            } catch (Throwable) {
            }
            throw new RuntimeException('সেটআপ মাঝপথে থেমে গেছে: '.$e->getMessage());
        } finally {
            config(['database.default' => $previousDefault]);
            DB::setDefaultConnection($previousDefault);
        }

        $this->writeEnv($data);
        $this->writeLock();
        Cache::flush();
        config(['cache.default' => $previousCache]);

        // now that .env exists, switch on the production caches (failure is harmless)
        app(SiteOptimizer::class)->run();
    }

    /** @param array<string, mixed> $data */
    private function writeEnv(array $data): void
    {
        $template = is_file(base_path('.env.example')) ? file_get_contents(base_path('.env.example')) : '';
        $db = $data['db'];

        $values = [
            'APP_NAME' => $data['site_name'],
            'APP_ENV' => 'production',
            'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
            'APP_DEBUG' => 'false',
            'APP_URL' => rtrim($data['site_url'], '/'),
            'SESSION_SECURE_COOKIE' => str_starts_with((string) $data['site_url'], 'https://') ? 'true' : 'false', // login cookie only over https
            'PORTAL_TAGLINE' => $data['site_tagline'] ?? '',
            'DB_CONNECTION' => $db['driver'],
            'ADMIN_NAME' => '',
            'ADMIN_EMAIL' => '',
            'ADMIN_PASSWORD' => '',   // the admin lives in the database; no password is left in a text file
        ];
        if ($db['driver'] === 'mysql') {
            $values += ['DB_HOST' => $db['host'], 'DB_PORT' => $db['port'], 'DB_DATABASE' => $db['name'], 'DB_USERNAME' => $db['user'], 'DB_PASSWORD' => $db['password'] ?? ''];
        } else {
            $values += ['DB_DATABASE' => $this->sqlitePath()];
        }

        $env = $template;
        foreach ($values as $key => $value) {
            $line = $key.'='.self::quoteEnv((string) $value);
            $count = 0;
            $env = preg_replace('/^'.preg_quote($key, '/').'=.*$/m', addcslashes($line, '\\$'), $env, 1, $count);
            if ($count === 0) {
                $env .= "\n".$line;
            }
        }

        if (file_put_contents(app()->environmentFilePath(), $env) === false) {
            throw new RuntimeException('.env ফাইল লেখা যায়নি। প্রজেক্ট ফোল্ডারের পারমিশন 755 করে আবার চেষ্টা করুন।');
        }
    }

    private function writeLock(): void
    {
        @mkdir(dirname(self::lockFile()), 0755, true);
        file_put_contents(self::lockFile(), 'installed '.now()->toDateTimeString()."\n");
        self::$memo = null;
    }

    /** Quotes a value so spaces, #, $ and quotes in passwords survive being read back by Laravel's .env parser. */
    public static function quoteEnv(string $value): string
    {
        if ($value === '') {
            return '""';
        }

        return '"'.addcslashes($value, '"\\$').'"';
    }

    private function sqlitePath(): string
    {
        return config('portal.install_sqlite') ?: database_path('database.sqlite');
    }

    /** @param array<string, mixed> $db */
    private function useConnection(array $db): void
    {
        if ($db['driver'] === 'sqlite') {
            $path = $this->sqlitePath();
            if (! is_file($path)) {
                @touch($path);
            }
            $config = array_merge(config('database.connections.sqlite'), ['database' => $path]);
        } else {
            $config = array_merge(config('database.connections.mysql'), [
                'host' => $db['host'], 'port' => $db['port'], 'database' => $db['name'],
                'username' => $db['user'], 'password' => $db['password'] ?? '',
            ]);
        }

        config(['database.connections.install' => $config]);
        DB::purge('install');
    }

    /** @param array<string, mixed> $db */
    private function friendlyDbError(Throwable $e, array $db): string
    {
        $msg = $e->getMessage();

        return match (true) {
            str_contains($msg, 'Access denied') => 'ডাটাবেসের ইউজারনেম বা পাসওয়ার্ড ভুল। cPanel-এ নাম ও ইউজারের শুরুতে আপনার cPanel ইউজারনেম (যেমন cpuser_) থাকে, সেটিসহ লিখুন।',
            str_contains($msg, 'Unknown database') => 'এই নামে কোনো ডাটাবেস নেই। cPanel -> MySQL Databases-এ বানানো পুরো নামটি (প্রিফিক্সসহ) লিখুন।',
            str_contains($msg, 'getaddrinfo'), str_contains($msg, 'Connection refused'), str_contains($msg, 'timed out') => 'ডাটাবেস সার্ভারে সংযোগ হয়নি। Host সাধারণত "localhost" হয়।',
            default => 'ডাটাবেসে সংযোগ করা যায়নি: '.mb_substr($msg, 0, 160),
        };
    }
}
