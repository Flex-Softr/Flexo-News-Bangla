<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\HomepageService;
use App\Support\Seo;

class PageController extends Controller
{
    public function show(string $slug, HomepageService $home)
    {
        $page = Page::query()->visible()->where('slug', $slug)->firstOrFail();

        return view('site.page', [
            'page' => $page,
            'mostRead' => $home->mostRead(),
            'seo' => Seo::page($page->title, \Illuminate\Support\Str::limit(strip_tags($page->body), 160), $page->url),
        ]);
    }
}
