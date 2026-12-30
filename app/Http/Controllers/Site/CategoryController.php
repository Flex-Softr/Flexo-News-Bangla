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
                $category->name.' — সর্বশেষ খবর',
                $category->description ?: $category->name.' বিভাগের সর্বশেষ সংবাদ',
                // each result page is its own canonical URL (page 2 must not point at page 1)
                $articles->currentPage() > 1 ? $category->url.'?page='.$articles->currentPage() : $category->url
            ) + ['breadcrumb' => [['প্রচ্ছদ', url('/')], [$category->name, $category->url]]],
        ]);
    }
}
