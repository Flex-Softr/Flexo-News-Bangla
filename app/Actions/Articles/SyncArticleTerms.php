<?php

namespace App\Actions\Articles;

use App\Models\Article;
use App\Services\PageCache;

/**
 * Saves a many-to-many list on an article ("categories" = extra categories, "locations").
 * One action for both so the clean-up rules (ints only, no duplicates, flush the cache) exist once.
 */
class SyncArticleTerms
{
    public function __construct(private readonly PageCache $cache) {}

    /**
     * @param  'categories'|'locations'  $relation
     * @param  array<int, mixed>|null  $ids
     * @param  int|null  $exclude  an id that must not be repeated (the main category)
     */
    public function __invoke(Article $article, string $relation, ?array $ids, ?int $exclude = null): void
    {
        $clean = collect($ids ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0 && $id !== $exclude)
            ->unique()->values()->all();

        $article->{$relation}()->sync($clean);
        $this->cache->flush();
    }
}
