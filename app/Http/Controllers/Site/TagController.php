<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Tag;
use App\Services\HomepageService;
use App\Support\Seo;
use Illuminate\Database\Query\Builder;

class TagController extends Controller
{
    public function __invoke(Tag $tag, HomepageService $home)
    {
        $articles = Article::query()
            ->forListing()->latestPublished()
            // Sub-select on the pivot's primary key: fast, and avoids join column clashes.
            ->whereIn('articles.id', fn (Builder $q) => $q->select('article_id')->from('article_tag')->where('tag_id', $tag->id))
            ->paginate(config('portal.pagination.category'));

        return view('site.tag', [
            'tag' => $tag,
            'articles' => $articles,
            'mostRead' => $home->mostRead(),
            'seo' => Seo::page($tag->name, "{$tag->name} সম্পর্কিত সর্বশেষ সংবাদ", $tag->url),
        ]);
    }
}
