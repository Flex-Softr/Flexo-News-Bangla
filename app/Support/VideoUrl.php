<?php

namespace App\Support;

/**
 * Understands the video links people actually paste:
 *   https://www.youtube.com/watch?v=ID   https://youtu.be/ID
 *   https://www.youtube.com/shorts/ID    https://www.youtube.com/embed/ID
 *   https://www.facebook.com/<page>/videos/123   https://fb.watch/xyz
 *
 * Returns null for anything else, so an editor cannot embed arbitrary sites.
 */
final class VideoUrl
{
    /** @return array{provider: string, id: ?string, url: string}|null */
    public static function parse(string $url): ?array
    {
        $url = trim($url);
        $parts = parse_url($url);
        if (! $parts || ! isset($parts['host']) || ! in_array($parts['scheme'] ?? '', ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower(preg_replace('/^(www|m)\./', '', $parts['host']));
        $path = $parts['path'] ?? '';

        if (in_array($host, ['youtube.com', 'youtube-nocookie.com', 'music.youtube.com'], true)) {
            parse_str($parts['query'] ?? '', $query);
            $id = $query['v'] ?? null;
            if (! $id && preg_match('#^/(?:shorts|embed|live|v)/([\w-]{11})#', $path, $m)) {
                $id = $m[1];
            }

            return self::youtube($id, $url);
        }

        if ($host === 'youtu.be') {
            return self::youtube(ltrim($path, '/'), $url);
        }

        if (in_array($host, ['facebook.com', 'fb.watch'], true)) {
            return ['provider' => 'facebook', 'id' => null, 'url' => $url];
        }

        return null;
    }

    /** @return array{provider: string, id: string, url: string}|null */
    private static function youtube(?string $id, string $url): ?array
    {
        $id = substr((string) $id, 0, 11);

        return preg_match('/^[\w-]{11}$/', $id) ? ['provider' => 'youtube', 'id' => $id, 'url' => $url] : null;
    }
}
