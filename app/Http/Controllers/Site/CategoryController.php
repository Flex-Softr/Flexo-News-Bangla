<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Services\HomepageService;
use App\Support\Seo;

class CategoryController extends Controller
{
    public function __invoke(Category $category, HomepageService $home)
    {
        $articles = Article::query()
            ->forListing()->latestPublished()
            ->inCategories($category->treeIds())
            ->paginate(per_page('category'));

        return view('site.category', [
            'category' => $category,
            'subcategories' => $category->children()->get(['id', 'name', 'slug']),
            'articles' => $articles,
            'mostRead' => $home->mostRead(),
            'seo' => Seo::page(
                $category->name,
                $category->description ?: $category->name.' বিভাগের সর্বশেষ সংবাদ',
                $category->url
            ),
        ]);
    }
}
