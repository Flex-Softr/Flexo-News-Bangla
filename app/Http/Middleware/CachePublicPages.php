<?php

namespace App\Http\Middleware;

use App\Services\PageCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-page HTML cache for anonymous visitors.
 *
 * A cache HIT returns the stored HTML without running controllers, queries or
 * Blade, so a cheap shared host can serve a traffic spike. The same headers
 * also tell Cloudflare / browsers how long they may keep the page.
 *
 * Safe because public routes have NO session, cookies or CSRF tokens, so every
 * visitor gets identical HTML.
 */
class CachePublicPages
{
    /** Query-string keys that are allowed to create a cache entry. */
    private const CACHEABLE_QUERY = ['page'];

    public function __construct(private readonly PageCache $cache) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->shouldCache($request)) {
            return $next($request);
        }

        $key = $this->cache->key('page:'.md5($request->path().'?'.$request->query('page', 1)));
        $ttl = (int) config('portal.cache.page_ttl');

        $hit = Cache::get($key);
        if (is_array($hit)) {
            return $this->build($hit['content'], $hit['type'], 'HIT');
        }

        $response = $next($request);

        if ($response->getStatusCode() === 200 && ! $response->headers->has('Set-Cookie')) {
            $type = $response->headers->get('Content-Type', 'text/html; charset=UTF-8');
            Cache::put($key, ['content' => $response->getContent(), 'type' => $type], $ttl);

            return $this->build((string) $response->getContent(), $type, 'MISS');
        }

        return $response;
    }

    private function shouldCache(Request $request): bool
    {
        if (! $request->isMethod('GET') || config('portal.cache.page_ttl') <= 0) {
            return false;
        }
        // Unknown query strings (e.g. ?q=, tracking params) would let anyone
        // fill the disk with cache files, so they bypass the cache.
        return collect($request->query())->keys()->diff(self::CACHEABLE_QUERY)->isEmpty();
    }

    private function build(string $content, string $type, string $state): Response
    {
        $edge = (int) config('portal.cache.edge_ttl');

        return response($content, 200, [
            'Content-Type' => $type,
            'Cache-Control' => "public, max-age=60, s-maxage=$edge, stale-while-revalidate=60",
            'X-Page-Cache' => $state,
        ]);
    }
}
