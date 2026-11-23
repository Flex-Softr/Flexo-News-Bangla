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
        $site = config('portal.name');

        return [
            'title' => $title ? "$title | $site" : $site.' - '.config('portal.tagline'),
            'description' => Str::limit(strip_tags($description ?: config('portal.description')), 200),
            'canonical' => $canonical ?: url()->current(),
            'image' => $image ?: asset(ltrim(config('portal.seo.default_image'), '/')),
            'type' => 'website',
            'noindex' => $noindex,
        ];
    }

    /** @return array<string, mixed> */
    public static function article(Article $article, bool $noindex = false): array
    {
        return array_merge(
            self::page($article->title, $article->summary, $article->url, $article->image_url, $noindex),
            [
                'type' => 'article',
                'published' => $article->published_at?->toIso8601String(),
                'modified' => $article->updated_at?->toIso8601String(),
                'author' => $article->author?->name,
                'section' => $article->category?->name,
                'headline' => $article->title,
            ],
        );
    }
}
