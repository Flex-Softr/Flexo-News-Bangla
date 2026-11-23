<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\HomepageService;
use App\Support\Seo;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request, HomepageService $home)
    {
        $term = trim(mb_substr((string) $request->query('q', ''), 0, 80));
        $articles = null;

        if (mb_strlen($term) >= 2) {
            // Escape LIKE wildcards so "%" typed by a visitor is searched literally.
            $like = '%'.addcslashes($term, '%_\\').'%';

            $articles = Article::query()
                ->forListing()->latestPublished()
                ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('excerpt', 'like', $like))
                ->paginate(config('portal.pagination.search'))
                ->withQueryString();
        }

        return view('site.search', [
            'term' => $term,
            'articles' => $articles,
            'mostRead' => $home->mostRead(),
            'seo' => Seo::page('অনুসন্ধান', null, route('search'), noindex: true),
        ]);
    }
}
