<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Category;
use Illuminate\Support\Collection;

/**
 * Read-side queries for the public site. Every method is cached through the
 * PageCache version stamp, so editors see changes on the next request and
 * normal visitors never hit the database.
 */
class HomepageService
{
    public function __construct(private readonly PageCache $cache) {}

    /** Main navigation. */
    public function menu(): Collection
    {
        return $this->cache->remember('menu', config('portal.cache.data_ttl'), fn () => Category::query()
            ->where('show_in_menu', true)
            ->orderBy('position')->orderBy('id')
            ->get(['id', 'name', 'slug']));
    }

    /**
     * Everything the home page needs.
     *
     * @return array{breaking: Collection, featured: Collection, latest: Collection, blocks: Collection}
     */
    public function home(): array
    {
        return $this->cache->remember('home', config('portal.cache.data_ttl'), function () {
            $cfg = config('portal.home');

            $breaking = Article::query()->forListing()->latestPublished()
                ->where('is_breaking', true)
                ->where('published_at', '>=', now()->subDay())
                ->limit($cfg['breaking'])->get();

            $featured = Article::query()->forListing()->latestPublished()
                ->where('is_featured', true)
                ->limit($cfg['featured'])->get();

            // If nobody marked articles as featured, fall back to the newest ones.
            if ($featured->isEmpty()) {
                $featured = Article::query()->forListing()->latestPublished()->limit($cfg['featured'])->get();
            }

            $latest = Article::query()->forListing()->latestPublished()
                ->whereNotIn('id', $featured->modelKeys())
                ->limit($cfg['latest'])->get();

            $blocks = Category::query()
                ->where('show_on_home', true)
                ->orderBy('position')->orderBy('id')
                ->limit(6)->get(['id', 'name', 'slug'])
                ->each(function (Category $category) use ($cfg) {
                    $category->setRelation('homeArticles', Article::query()->forListing()->latestPublished()
                        ->where('category_id', $category->id)
                        ->limit($cfg['per_category_block'])->get());
                })
                ->filter(fn (Category $c) => $c->homeArticles->isNotEmpty())
                ->values();

            return compact('breaking', 'featured', 'latest', 'blocks');
        });
    }

    /** Sidebar widgets shown on article / category pages. */
    public function mostRead(): Collection
    {
        return $this->cache->remember('most-read', config('portal.cache.data_ttl'), fn () => Article::query()
            ->forListing()->published()
            ->where('published_at', '>=', now()->subDays(7))
            ->where('views_count', '>', 0)
            ->orderByDesc('views_count')
            ->limit(config('portal.home.most_read'))->get());
    }

    public function latest(int $limit = 6): Collection
    {
        return $this->cache->remember("latest-$limit", config('portal.cache.data_ttl'), fn () => Article::query()
            ->forListing()->latestPublished()->limit($limit)->get());
    }

    /** Related stories: same category, newest first (cheap and good enough). */
    public function related(Article $article, int $limit = 4): Collection
    {
        return $this->cache->remember("related-{$article->id}", config('portal.cache.data_ttl'), fn () => Article::query()
            ->forListing()->latestPublished()
            ->where('category_id', $article->category_id)
            ->whereKeyNot($article->id)
            ->limit($limit)->get());
    }
}
