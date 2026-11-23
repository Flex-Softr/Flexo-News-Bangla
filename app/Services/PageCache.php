<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * "Version stamp" cache invalidation.
 *
 * The file cache driver on shared hosting does NOT support cache tags, so we
 * cannot say "forget everything about articles". Instead every cache key
 * contains a version string. When content changes we simply generate a NEW
 * version -> all old keys are never read again and expire on their own.
 * One cheap write invalidates the whole public site.
 */
class PageCache
{
    private const VERSION_KEY = 'portal:cache-version';

    public function version(): string
    {
        return (string) Cache::rememberForever(self::VERSION_KEY, fn () => Str::random(8));
    }

    /** Call whenever published content changes (article/category saved...). */
    public function flush(): void
    {
        Cache::forever(self::VERSION_KEY, Str::random(8));

        // old-version files are never read again, so sweep them (after the response, at most every 10 min)
        defer(fn () => app(CachePruner::class)->pruneIfDue());
    }

    public function key(string $name): string
    {
        return 'portal:'.$this->version().':'.$name;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function remember(string $name, int $ttl, Closure $callback): mixed
    {
        return Cache::remember($this->key($name), $ttl, $callback);
    }
}
