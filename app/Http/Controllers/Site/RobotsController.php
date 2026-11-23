<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/** robots.txt built from the real domain, so nobody has to edit a file before going live. */
class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        $body = "User-agent: *\nDisallow: /admin\nDisallow: /search\nDisallow: /hit/\n\n"
            .'Sitemap: '.url('/sitemap.xml')."\n"
            .'Sitemap: '.url('/sitemap-news.xml')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
