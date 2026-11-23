<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\HomepageService;
use App\Support\Seo;

class HomeController extends Controller
{
    public function __invoke(HomepageService $home)
    {
        return view('site.home', [
            ...$home->home(),
            'mostRead' => $home->mostRead(),
            'seo' => Seo::page(canonical: url('/')),
        ]);
    }
}
