<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Minimal whitelist HTML sanitizer for article bodies (protects against XSS
 * if a reporter's account is compromised or they paste unsafe HTML).
 *
 * Only tags/attributes listed below survive. Everything else is unwrapped
 * (text kept) or removed (script/style/iframe...).
 */
final class HtmlSanitizer
{
    /** tag => allowed attributes */
    private const ALLOWED = [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'strike' => [],
        'h2' => [], 'h3' => [], 'h4' => [],
        'ul' => [], 'ol' => [], 'li' => [],
        'blockquote' => [], 'pre' => [], 'div' => [], 'span' => [],
        'a' => ['href', 'title'],
        'figure' => [], 'figcaption' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => [],
        'img' => ['src', 'alt', 'width', 'height'],
    ];

    /** class names the editor may use (everything else is stripped) */
    private const CLASSES = [
        'figure' => ['fig', 'fig--25', 'fig--50', 'fig--75', 'fig--100', 'fig--left', 'fig--center', 'fig--right'],
        'div' => ['gallery', 'gallery--2', 'gallery--3', 'gallery--4', 'embed', 'embed--yt', 'embed--fb'],
        'p' => ['ql-align-center', 'ql-align-right', 'ql-align-justify'],
        'h2' => ['ql-align-center', 'ql-align-right', 'ql-align-justify'],
        'h3' => ['ql-align-center', 'ql-align-right', 'ql-align-justify'],
        'h4' => ['ql-align-center', 'ql-align-right', 'ql-align-justify'],
        'blockquote' => ['ql-align-center', 'ql-align-right', 'ql-align-justify'],
        'li' => ['ql-align-center', 'ql-align-right', 'ql-align-justify'],
    ];

    /** The only iframes that survive: YouTube (privacy mode) and Facebook video/post plugins. */
    private const IFRAME_SRC = [
        '#^https://www\.youtube-nocookie\.com/embed/[A-Za-z0-9_-]{6,15}$#',
        '#^https://www\.facebook\.com/plugins/(video|post)\.php\?href=[A-Za-z0-9%._~\-]{1,600}&show_text=(false|true)$#',
    ];

    /** Removed together with their content. */
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'svg', 'math'];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        // The editor's "Heading" button emits <h1>; the page title is the only h1.
        $html = preg_replace('#<(/?)h1\b#i', '<$1h2', $html) ?? $html;

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        // The <meta> hint makes libxml read the fragment as UTF-8 (Bangla!).
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="__root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('__root');
        if (! $root) {
            return e(strip_tags($html));
        }

        self::walk($root);

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $dom->saveHTML($child);
        }

        return trim($out);
    }

    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if ($tag === 'iframe') {
                if (self::validEmbed($child, $node)) {
                    foreach (iterator_to_array($child->attributes) as $a) {
                        $child->removeAttribute($a->name);
                    }
                    $child->setAttribute('src', $src = self::$embedSrc);
                    $child->setAttribute('loading', 'lazy');
                    $child->setAttribute('allowfullscreen', '');
                    $child->setAttribute('title', 'ভিডিও');
                } else {
                    $node->removeChild($child);
                }

                continue;
            }

            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);

                continue;
            }

            self::walk($child);

            if (! isset(self::ALLOWED[$tag])) {
                // Unknown tag: keep its children, drop the wrapper.
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }

            self::cleanAttributes($child, self::ALLOWED[$tag]);
            self::cleanClasses($child, $tag);

            // an embed wrapper without a valid video inside is just an empty box
            if ($tag === 'div' && in_array('embed', preg_split('/\s+/', $child->getAttribute('class')) ?: [], true) && $child->getElementsByTagName('iframe')->length === 0) {
                $node->removeChild($child);

                continue;
            }

            if ($tag === 'a') {
                if (! self::safeUrl($child->getAttribute('href'))) {
                    $child->removeAttribute('href');
                } else {
                    $child->setAttribute('rel', 'noopener noreferrer nofollow');
                    $child->setAttribute('target', '_blank');
                }
            }

            if ($tag === 'img') {
                $src = $child->getAttribute('src');
                if (! self::safeUrl($src, imageOnly: true) || ! self::ownUpload($src)) {
                    $node->removeChild($child);
                } else {
                    $child->setAttribute('loading', 'lazy');
                    $child->setAttribute('decoding', 'async');
                    foreach (['width', 'height'] as $dim) {
                        if ($child->hasAttribute($dim) && ! ctype_digit($child->getAttribute($dim))) {
                            $child->removeAttribute($dim);
                        }
                    }
                }
            }
        }
    }

    private static string $embedSrc = '';

    private static function validEmbed(DOMElement $iframe, DOMNode $parent): bool
    {
        $src = trim($iframe->getAttribute('src'));
        foreach (self::IFRAME_SRC as $re) {
            if (preg_match($re, $src) === 1) {
                self::$embedSrc = $src;

                return $parent instanceof DOMElement && in_array('embed', preg_split('/\s+/', $parent->getAttribute('class')) ?: [], true);
            }
        }

        return false;
    }

    /** Images must be files from this site's own /uploads folder (no hot-linking, no tracking pixels). */
    private static function ownUpload(string $src): bool
    {
        $src = trim($src);
        if (str_starts_with($src, '/uploads/')) {
            return ! str_contains($src, '..');
        }
        $base = rtrim((string) config('app.url'), '/');

        return $base !== '' && str_starts_with($src, $base.'/uploads/') && ! str_contains($src, '..');
    }

    private static function cleanClasses(DOMElement $el, string $tag): void
    {
        $allowed = self::CLASSES[$tag] ?? [];
        $keep = array_values(array_intersect(preg_split('/\s+/', trim($el->getAttribute('class'))) ?: [], $allowed));
        $keep ? $el->setAttribute('class', implode(' ', $keep)) : $el->removeAttribute('class');
    }

    /** @param  list<string>  $allowed */
    private static function cleanAttributes(DOMElement $el, array $allowed): void
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            if (strtolower($attr->name) !== 'class' && ! in_array(strtolower($attr->name), $allowed, true)) {
                $el->removeAttribute($attr->name);
            }
        }
    }

    private static function safeUrl(string $url, bool $imageOnly = false): bool
    {
        $url = trim(preg_replace('/[\x00-\x20]+/', '', $url) ?? '');
        if ($url === '') {
            return false;
        }
        // relative urls and http(s) only; mailto only for links
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return true;
        }
        if (preg_match('#^https?://#i', $url)) {
            return true;
        }

        return ! $imageOnly && preg_match('#^mailto:#i', $url) === 1;
    }
}
