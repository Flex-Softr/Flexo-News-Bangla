<?php

namespace App\Observers;

use App\Models\Category;
use App\Services\PageCache;

class CategoryObserver
{
    public function __construct(private readonly PageCache $cache) {}

    public function saved(Category $category): void
    {
        $this->cache->flush();
    }

    public function deleted(Category $category): void
    {
        $this->cache->flush();
    }
}
