<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Pulls images that an article links from OTHER websites into this site's media library, so
 * (1) the story keeps its pictures when the other site disappears, (2) the sanitizer can allow
 * only our own /uploads/ files, and (3) readers never contact third-party servers.
 *
 * Because the server fetches a URL typed by a user, it is locked down (SSRF protection):
 * http/https on ports 80/443 only, public IP addresses only (the IP we checked is the IP we
 * connect to), at most 3 redirects (each re-checked), 8 MB, a short time limit, images only.
 */
class RemoteImageImporter
{
    private const MAX_IMAGES = 12;
    private const TIME_BUDGET = 25; // seconds for all images of one save

    public function __construct(private readonly ImageService $images) {}

    /** Returns the html with every external <img src> replaced by a local /uploads/ path where possible. */
    public function localize(string $html): string
    {
        if (stripos($html, '<img') === false) {
            return $html;
        }

        $started = microtime(true);
        $done = [];

        return (string) preg_replace_callback('/<img\b[^>]*>/i', function (array $m) use (&$done, $started) {
            if (! preg_match('/\bsrc\s*=\s*(["\'])(https?:\/\/[^"\']+)\1/i', $m[0], $s)) {
                return $m[0];
            }
            $url = html_entity_decode($s[2]);
            if ($this->isOwn($url)) {
                return $m[0];
            }
            if (! array_key_exists($url, $done)) {
                $over = count($done) >= self::MAX_IMAGES || (microtime(true) - $started) > self::TIME_BUDGET;
                $done[$url] = $over ? null : $this->import($url);
            }
            // failed imports are left alone: the sanitizer removes foreign images afterwards
            return $done[$url] ? str_replace($s[0], 'src="/uploads/'.$done[$url].'"', $m[0]) : $m[0];
        }, $html);
    }

    /** @return string|null path relative to public/uploads */
    public function import(string $url): ?string
    {
        try {
            $body = $this->download($url);
            $tmp = tempnam(sys_get_temp_dir(), 'imp');
            file_put_contents($tmp, $body);
            $name = basename((string) parse_url($url, PHP_URL_PATH)) ?: 'image';

            try {
                return $this->images->storeArticleImage(new UploadedFile($tmp, $name, null, null, true));
            } finally {
                @unlink($tmp);
            }
        } catch (RuntimeException|Throwable) {
            return null;
        }
    }

    private function download(string $url): string
    {
        for ($hop = 0; $hop < 4; $hop++) {
            $p = parse_url($url);
            $host = strtolower((string) ($p['host'] ?? ''));
            $scheme = strtolower((string) ($p['scheme'] ?? ''));
            $port = (int) ($p['port'] ?? ($scheme === 'https' ? 443 : 80));
            if (! in_array($scheme, ['http', 'https'], true) || $host === '' || ! in_array($port, [80, 443], true) || isset($p['user'])) {
                throw new RuntimeException('url not allowed');
            }
            $ip = $this->resolve($host);
            if ($ip === null || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new RuntimeException('address not allowed');
            }

            $response = Http::timeout(8)->connectTimeout(4)
                ->withHeaders(['User-Agent' => 'NewsPortalImageImporter/1.0', 'Accept' => 'image/*'])
                ->withOptions([
                    'allow_redirects' => false,
                    'curl' => [CURLOPT_RESOLVE => ["$host:$port:$ip"]],
                ])->get($url);

            if ($response->redirect()) {
                $next = $response->header('Location');
                $url = $next !== '' && ! preg_match('#^https?://#i', $next)
                    ? $scheme.'://'.$host.($next[0] === '/' ? '' : '/').$next
                    : $next;

                continue;
            }
            if (! $response->ok() || ! str_starts_with(strtolower((string) $response->header('Content-Type')), 'image/')) {
                throw new RuntimeException('not an image');
            }
            $body = $response->body();
            if (strlen($body) > (int) config('portal.images.max_upload_kb') * 1024) {
                throw new RuntimeException('too large');
            }

            return $body;
        }

        throw new RuntimeException('too many redirects');
    }

    /** Overridable in tests. */
    protected function resolve(string $host): ?string
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return $host;
        }
        $ips = @gethostbynamel($host);

        return $ips ? $ips[0] : null;
    }

    private function isOwn(string $url): bool
    {
        $base = rtrim((string) config('app.url'), '/');

        return str_starts_with($url, '/uploads/') || ($base !== '' && str_starts_with($url, $base.'/uploads/'));
    }
}
