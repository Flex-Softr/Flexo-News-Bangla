<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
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

        // a box the owner emptied on purpose stays empty (no built-in name coming back)
        if (array_key_exists($key, $all) && $all[$key] === '' && $this->allowsEmpty($key)) {
            return '';
        }

        return $default ?? config("settings.fields.$key.default");
    }

    /** @return array<string, mixed> only the values stored in the database */
    public function all(): array
    {
        // the cache and the database only ever hold the encrypted form of secrets; they are opened in memory here
        return $this->memo ??= $this->openSecrets($this->load());
    }

    /** @param array<string, mixed> $values */
    public function setMany(array $values): void
    {
        // Anything that changes how a photo card looks makes every stored share card outdated.
        $cardKeys = ['card_template', 'card_cta', 'card_font', 'font_secondary', 'logo', 'color_primary', 'site_name'];
        $restyle = false;
        foreach ($cardKeys as $k) {
            if (array_key_exists($k, $values) && (string) $values[$k] !== (string) $this->get($k)) {
                $restyle = true;
            }
        }

        foreach ($values as $key => $value) {
            if ($value === null && $this->allowsEmpty($key)) {
                $value = ''; // the form sends "" as null; keep it as an explicit "empty"
            }
            if ($this->isSecret($key) && is_string($value) && $value !== '' && ! str_starts_with($value, 'enc:')) {
                $value = 'enc:'.Crypt::encryptString($value);
            }
            Setting::updateOrCreate(['key' => $key], ['value' => is_bool($value) ? ($value ? '1' : '0') : $value]);
        }

        if ($restyle && Schema::hasColumn('articles', 'card_for')) {
            \App\Models\Article::query()->toBase()->update(['card_for' => null]);
        }

        Cache::forget($this->cacheKey());
        $this->memo = null;
        $this->pageCache->flush();
    }

    /** SMTP password, API keys and the push private key are stored encrypted (key = APP_KEY). */
    public function isSecret(string $key): bool
    {
        return $key === 'push_vapid_private' || (config("settings.fields.$key.type") === 'secret');
    }

    /** @param array<string, mixed> $all */
    private function openSecrets(array $all): array
    {
        foreach ($all as $key => $value) {
            if (is_string($value) && str_starts_with($value, 'enc:') && $this->isSecret($key)) {
                try {
                    $all[$key] = Crypt::decryptString(substr($value, 4));
                } catch (Throwable) {
                    $all[$key] = null; // APP_KEY changed: treat as not set instead of crashing
                }
            }
        }

        return $all;
    }

    /** Free-text fields (site name, tagline ...) may be emptied; numbers, colours and selects always fall back to their default. */
    private function allowsEmpty(string $key): bool
    {
        $field = config("settings.fields.$key");
        if (! is_array($field)) {
            return false;
        }

        return $field['allow_empty'] ?? (in_array($field['type'] ?? '', ['text', 'textarea'], true) && ! ($field['hidden'] ?? false));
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

    public function forgetCache(): void
    {
        Cache::forget($this->cacheKey());
        $this->memo = null;
    }

    private function cacheKey(): string
    {
        return 'portal:settings';
    }
}
