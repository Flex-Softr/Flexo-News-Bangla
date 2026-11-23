<?php

namespace App\Observers;

use App\Models\Article;
use App\Services\PageCache;

/**
 * Any change to an article invalidates the public cache so readers see
 * edits / corrections immediately (within the next request).
 */
class ArticleObserver
{
    public function __construct(private readonly PageCache $cache) {}

    public function saved(Article $article): void
    {
        $this->cache->flush();
    }

    public function deleted(Article $article): void
    {
        $this->cache->flush();
    }

    public function restored(Article $article): void
    {
        $this->cache->flush();
    }
}
