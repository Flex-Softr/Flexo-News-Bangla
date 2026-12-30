<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /** Classic sitemap: home + categories + the newest 2000 articles. */
    public function index(): Response
    {
        $articles = Article::query()->published()
            ->orderByDesc('published_at')->limit(2000)
            ->get(['id', 'slug', 'published_at', 'updated_at']);

        return $this->xml(view('feeds.sitemap', [
            // empty categories are "thin pages" for Google, so they stay out of the sitemap
            'categories' => Category::query()->get(['id', 'slug', 'updated_at', 'parent_id'])
                ->filter(fn (Category $c) => Article::query()->published()->inCategories($c->treeIds())->exists())->values(),
            'articles' => $articles,
        ]));
    }

    /**
     * Google News sitemap: ONLY articles from the last 48 hours (Google's rule).
     * Submit this URL in Google Search Console / Publisher Center.
     */
    public function news(): Response
    {
        $articles = Article::query()->published()
            ->where('published_at', '>=', now()->subHours(48))
            ->orderByDesc('published_at')->limit(1000)
            ->get(['id', 'slug', 'title', 'published_at']);

        return $this->xml(view('feeds.sitemap-news', ['articles' => $articles]));
    }

    private const DECLARATION = '<'.'?xml version="1.0" encoding="UTF-8"?'.">\n";

    private function xml($view): Response
    {
        return response(self::DECLARATION.ltrim($view->render()), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
