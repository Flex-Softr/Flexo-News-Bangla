<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\Response;

class FeedController extends Controller
{
    /** RSS 2.0 feed of the 30 newest articles. */
    public function __invoke(): Response
    {
        $articles = Article::query()->forListing()->latestPublished()->limit(30)->get();

        return response('<'.'?xml version="1.0" encoding="UTF-8"?'.">\n".ltrim(view('feeds.rss', ['articles' => $articles])->render()), 200, [
            'Content-Type' => 'application/rss+xml; charset=UTF-8',
        ]);
    }
}
