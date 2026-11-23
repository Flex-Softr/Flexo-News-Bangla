<?php

namespace App\Actions\Articles;

use App\Models\Article;

/**
 * Counts one page view.
 *
 * Public pages are served from cache, so PHP never runs on a normal visit.
 * A tiny JavaScript beacon (public/js/site.js) calls this action instead.
 * We update the column with a raw increment and WITHOUT touching timestamps /
 * model events, so this never invalidates the page cache.
 */
class IncrementArticleViews
{
    public function __invoke(int $articleId): void
    {
        Article::query()
            ->published()
            ->whereKey($articleId)
            ->toBase()
            ->increment('views_count');
    }
}
