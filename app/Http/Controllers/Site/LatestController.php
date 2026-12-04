<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\HomepageService;
use App\Support\Seo;

/** সর্বশেষ: every published story, newest first (the first link of the default menu). */
class LatestController extends Controller
{
    public function __invoke(HomepageService $home)
    {
        return view('site.latest', [
            'articles' => Article::query()->forListing()->latestPublished()->paginate(per_page('category')),
            'title' => setting('menu_latest_label') ?: 'সর্বশেষ',
            'seo' => Seo::page(setting('menu_latest_label') ?: 'সর্বশেষ', 'সর্বশেষ প্রকাশিত সংবাদ', route('latest')),
        ]);
    }
}
