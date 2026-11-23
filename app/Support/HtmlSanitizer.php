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
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [],
        'h2' => [], 'h3' => [], 'h4' => [],
        'ul' => [], 'ol' => [], 'li' => [],
        'blockquote' => [], 'pre' => [], 'div' => [], 'span' => [],
        'a' => ['href', 'title'],
        'figure' => [], 'figcaption' => [],
        'img' => ['src', 'alt'],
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
                if (! self::safeUrl($src, imageOnly: true)) {
                    $node->removeChild($child);
                } else {
                    $child->setAttribute('loading', 'lazy');
                }
            }
        }
    }

    /** @param  list<string>  $allowed */
    private static function cleanAttributes(DOMElement $el, array $allowed): void
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            if (! in_array(strtolower($attr->name), $allowed, true)) {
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
