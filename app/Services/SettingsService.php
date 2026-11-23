<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Reads / writes the settings defined in config/settings.php.
 *
 * Reads are cached (and memoised per request). Saving bumps the page-cache
 * version, so a changed logo or colour shows up on the very next request.
 */
class SettingsService
{
    /** @var array<string, mixed>|null */
    private ?array $memo = null;

    public function __construct(private readonly PageCache $pageCache) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        if (array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '') {
            return $all[$key];
        }

        return $default ?? config("settings.fields.$key.default");
    }

    /** @return array<string, mixed> only the values stored in the database */
    public function all(): array
    {
        return $this->memo ??= $this->load();
    }

    /** @param array<string, mixed> $values */
    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => is_bool($value) ? ($value ? '1' : '0') : $value]);
        }

        Cache::forget($this->cacheKey());
        $this->memo = null;
        $this->pageCache->flush();
    }

    /** @return array<string, mixed> */
    private function load(): array
    {
        try {
            return Cache::rememberForever($this->cacheKey(), function () {
                if (! Schema::hasTable('settings')) {
                    return [];
                }

                return Setting::query()->pluck('value', 'key')->all();
            });
        } catch (Throwable) {
            // Database not ready yet (fresh install / `php artisan migrate` running).
            return [];
        }
    }

    private function cacheKey(): string
    {
        return 'portal:settings';
    }
}
