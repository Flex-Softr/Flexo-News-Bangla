<?php

namespace App\Support;

use App\Models\Article;
use Illuminate\Support\Str;

/**
 * Builds the array consumed by resources/views/partials/seo.blade.php
 * (title, meta description, canonical, Open Graph, JSON-LD ...).
 * Keeping it here means controllers stay thin and views stay dumb.
 */
final class Seo
{
    /** @return array<string, mixed> */
    public static function page(
        ?string $title = null,
        ?string $description = null,
        ?string $canonical = null,
        ?string $image = null,
        bool $noindex = false,
    ): array {
        $site = setting('site_name');
        // Home page (no $title): "Bangla name — tagline" so the Bangla brand is in the <title>
        $brand = filled(setting('site_name_bn')) && setting('site_name_bn') !== $site ? setting('site_name_bn').' ('.$site.')' : $site;

        return [
            'title' => $title ? "$title | $site" : trim($brand.(filled(setting('site_tagline')) ? ' — '.setting('site_tagline') : ''), ' —'),
            'description' => Str::limit(strip_tags($description ?: setting('site_description')), 200),
            'canonical' => $canonical ?: url()->current(),
            'image' => $image ?: (upload_url(setting('share_image')) ?: asset(ltrim(config('portal.seo.default_image'), '/'))),
            'type' => 'website',
            'noindex' => $noindex,
        ];
    }

    /** @return array<string, mixed> */
    public static function article(Article $article, bool $noindex = false): array
    {
        return array_merge(
            self::page($article->title, $article->summary, $article->url, $article->image_url, $noindex),
            [],
            [
                'type' => 'article',
                'published' => $article->published_at?->toIso8601String(),
                'modified' => $article->updated_at?->toIso8601String(),
                'author' => $article->reporter?->name ?? setting('byline_default_name'),
                'section' => $article->category?->name,
                'headline' => $article->title,
            ],
        );
    }
}
