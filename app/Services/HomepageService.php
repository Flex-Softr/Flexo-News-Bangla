<?php

namespace App\Services;

use App\Enums\HomeLayout;
use App\Models\Article;
use App\Models\Category;
use App\Models\Location;
use App\Models\Video;
use Illuminate\Support\Collection;

/**
 * Read-side queries for the public site. Every method is cached through the
 * PageCache version stamp, so editors see changes on the next request and
 * normal visitors never hit the database.
 */
class HomepageService
{
    public function __construct(private readonly PageCache $cache) {}

    /**
     * Main navigation as a two-level tree: top-level categories, each with a
     * "children" relation (used by the slide-out menu).
     */
    public function menu(): Collection
    {
        return $this->cache->remember('menu', config('portal.cache.data_ttl'), function () {
            $all = Category::query()
                ->where('show_in_menu', true)
                ->orderBy('position')->orderBy('id')
                ->get(['id', 'parent_id', 'name', 'slug']);

            $ids = $all->modelKeys();

            // A child whose parent is hidden from the menu is promoted to top level.
            $roots = $all->filter(fn (Category $c) => ! $c->parent_id || ! in_array($c->parent_id, $ids, true))->values();

            return $roots->each(fn (Category $root) => $root->setRelation(
                'children',
                $all->where('parent_id', $root->id)->values()
            ));
        });
    }

    /**
     * Everything the home page needs.
     *
     * @return array<string, mixed>
     */
    public function home(): array
    {
        return $this->cache->remember('home', config('portal.cache.data_ttl'), function () {
            $cfg = config('portal.home');

            $breaking = Article::query()->forListing()->latestPublished()
                ->where('is_breaking', true)
                ->where('published_at', '>=', now()->subDay())
                ->limit($cfg['breaking'])->get();

            // Top area needs 6 stories: lead, second lead and a row of 4.
            $top = Article::query()->forListing()->latestPublished()
                ->where('is_featured', true)
                ->when((int) setting('home_top_days') > 0, fn ($q) => $q->where('published_at', '>=', now()->subDays((int) setting('home_top_days'))))
                ->limit(6)->get();
            if ($top->count() < 6) {
                $top = $top->concat(
                    Article::query()->forListing()->latestPublished()
                        ->whereNotIn('id', $top->modelKeys())
                        ->limit(6 - $top->count())->get()
                );
            }

            $latest = Article::query()->forListing()->latestPublished()
                ->whereNotIn('id', $top->modelKeys())
                ->limit((int) setting('home_latest_count'))->get();

            $blocks = $this->homeBlocks();

            return [
                'breaking' => $breaking,
                'lead' => $top->get(0),
                'second' => $top->get(1),
                'cards' => $top->slice(2)->values(),
                'latest' => $latest,
                'videos' => $this->homeVideos(),
                'sections' => $this->sections($blocks),
            ];
        });
    }

    /**
     * Turns the ordered category blocks into the final top-to-bottom list of home
     * sections: consecutive "compact" blocks are grouped three per row, the video
     * band is inserted after N sections and a banner ad after every Nth section.
     * The Blade view then only has to loop - no layout logic in templates.
     *
     * @return list<array<string, mixed>>
     */
    private function sections(Collection $blocks): array
    {
        // Pass 1: group consecutive compact blocks, three per row.
        $groups = [];
        foreach ($blocks as $block) {
            $last = array_key_last($groups);

            if ($block->home_layout === HomeLayout::Compact) {
                if ($last !== null && $groups[$last]['type'] === 'compact' && count($groups[$last]['categories']) < 3) {
                    $groups[$last]['categories'][] = $block;
                } else {
                    $groups[] = ['type' => 'compact', 'categories' => [$block]];
                }
            } else {
                $groups[] = ['type' => 'block', 'category' => $block];
            }
        }

        // Pass 2: insert the video band and the banner ads between the groups.
        $videoAfter = (int) setting('home_video_after');
        $adEvery = (int) setting('home_ad_every');
        $showVideo = (bool) setting('home_video_enabled');

        $sections = [];
        $adIndex = 0;
        $loc = $this->locationWidget();
        $locAfter = (int) setting('home_loc_after');
        $addLoc = function () use (&$sections, $loc) {
            if ($loc) {
                $sections[] = ['type' => 'location', 'data' => $loc];
            }
        };

        if ($locAfter === 0) {
            $addLoc();
        }

        if ($showVideo && $videoAfter === 0) {
            $sections[] = ['type' => 'video'];
        }

        foreach ($groups as $i => $group) {
            $sections[] = $group;
            $n = $i + 1;

            if ($locAfter === $n) {
                $addLoc();
            }

            if ($showVideo && $videoAfter === $n) {
                $sections[] = ['type' => 'video'];
            }
            // Never put a banner as the very last element.
            if ($adEvery > 0 && $n % $adEvery === 0 && $n < count($groups)) {
                $sections[] = ['type' => 'ad', 'index' => $adIndex++];
            }
        }

        if ($locAfter > count($groups)) {
            $addLoc();
        }

        if ($showVideo && $videoAfter > count($groups)) {
            $sections[] = ['type' => 'video'];
        }

        return $sections;
    }

    /** Category blocks in the order and design chosen in the admin panel. */
    private function homeBlocks(): Collection
    {
        $categories = Category::query()->get(['id', 'parent_id', 'name', 'slug', 'color', 'home_layout', 'home_limit', 'show_on_home', 'home_position', 'position']);

        return $categories
            ->where('show_on_home', true)
            ->sortBy([['home_position', 'asc'], ['id', 'asc']])
            ->values()
            ->map(function (Category $category) use ($categories) {
                // A parent block also shows stories of its sub-categories.
                $ids = $categories->where('parent_id', $category->id)->pluck('id')->prepend($category->id)->all();

                $category->setRelation('homeArticles', Article::query()->forListing()->latestPublished()
                    ->inCategories($ids)
                    ->limit(max(1, (int) $category->home_limit))->get());

                return $category;
            })
            ->filter(fn (Category $c) => $c->homeArticles->isNotEmpty())
            ->values();
    }

    public function homeVideos(): Collection
    {
        return Video::query()->visible()->where('show_on_home', true)->ordered()
            ->limit((int) setting('home_video_count'))->get();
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

    /**
     * Latest stories of a place (and everything below it) plus the places directly under it.
     * Shared by the home widget's first paint and the /location-feed JSON the widget calls.
     *
     * @return array{location: Location, children: Collection, articles: Collection}
     */
    public function locationFeed(Location $location, ?int $limit = null): array
    {
        $limit ??= max(3, min(12, (int) setting('home_loc_limit')));

        return $this->cache->remember("locfeed-{$location->id}-$limit", config('portal.cache.data_ttl'), fn () => [
            'location' => $location,
            'children' => $location->children()->active()->get(['id', 'name', 'slug']),
            'articles' => Article::query()->forListing()->latestPublished()
                ->inLocations($location->treeIds())->limit($limit)->get(),
        ]);
    }

    /** Data for the home "area news" section, or null when it is off / there is nothing to show. */
    private function locationWidget(): ?array
    {
        if (! setting('home_loc_enabled')) {
            return null;
        }
        $root = (int) setting('home_loc_root') ? Location::query()->active()->find((int) setting('home_loc_root')) : null;
        $tabs = Location::query()->active()->where('parent_id', $root?->id)->orderBy('position')->orderBy('id')->get(['id', 'name', 'slug', 'path']);
        if ($tabs->isEmpty()) {
            return null;
        }

        return [
            'title' => setting('home_loc_title') ?: 'এলাকার খবর',
            'style' => setting('home_loc_style') === 'filter' ? 'filter' : 'tabs',
            'root' => $root,
            'tabs' => $tabs,
            'first' => $this->locationFeed($tabs->first()),
        ];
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
