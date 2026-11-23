<?php

namespace App\Actions\Articles;

use App\Models\Article;
use App\Services\PageCache;

/** Saves the "also show in" categories. The main category is never repeated here. */
class SyncArticleCategories
{
    public function __construct(private readonly PageCache $cache) {}

    /** @param  array<int, mixed>|null  $ids */
    public function __invoke(Article $article, ?array $ids): void
    {
        $clean = collect($ids ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0 && $id !== (int) $article->category_id)
            ->unique()->values()->all();

        $article->categories()->sync($clean);
        $this->cache->flush();
    }
}
