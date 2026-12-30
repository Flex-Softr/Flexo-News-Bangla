<?php

use App\Http\Controllers\Site\ArchiveController;
use App\Http\Controllers\Site\ArticleController;
use App\Http\Controllers\Site\LocationController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\CategoryController;
use App\Http\Controllers\Site\FeedController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\RobotsController;
use App\Http\Controllers\Site\SearchController;
use App\Http\Controllers\Site\SitemapController;
use App\Http\Controllers\Site\SubmissionController;
use App\Http\Controllers\Site\TagController;
use App\Http\Controllers\Site\VideoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public site routes  (group "public": no session, no cookies, cacheable)
|--------------------------------------------------------------------------
| Rule: nothing in this file may depend on "who is logged in".
*/

Route::get('/', HomeController::class)->name('home');

// The numeric id is the real key; the slug is only decoration for readers & SEO.
Route::get('/news/{article}/{slug?}', [ArticleController::class, 'show'])
    ->whereNumber('article')
    ->name('article.show');

// Called by public/js/site.js (sendBeacon) because cached pages never reach PHP.
Route::post('/hit/{article}/{type?}', [ArticleController::class, 'hit'])
    ->whereNumber('article')
    ->whereIn('type', ['view', 'card', 'share'])
    ->middleware('throttle:30,1')
    ->name('article.hit');

Route::get('/category/{category:slug}', CategoryController::class)->name('category.show');
Route::get('/location/{location:slug}', [LocationController::class, 'show'])->name('location.show');
Route::get('/location-feed/{id?}', [LocationController::class, 'feed'])->whereNumber('id')->name('location.feed');
Route::get('/archive', ArchiveController::class)->middleware('throttle:search')->name('archive');
Route::get('/tag/{tag:slug}', TagController::class)->name('tag.show');
Route::get('/latest', \App\Http\Controllers\Site\LatestController::class)->name('latest');
Route::get('/videos', [VideoController::class, 'index'])->name('videos');
Route::get('/video/{video}/{slug?}', [VideoController::class, 'show'])->whereNumber('video')->name('video.show');
Route::get('/page/{slug}', [PageController::class, 'show'])->name('page.show');
Route::get('/contact', [SubmissionController::class, 'form'])->defaults('type', 'contact')->name('contact');
Route::post('/contact', [SubmissionController::class, 'store'])->defaults('type', 'contact')->middleware('throttle:submit')->name('contact.store');
Route::get('/send-news', [SubmissionController::class, 'form'])->defaults('type', 'news')->name('news.send');
Route::post('/send-news', [SubmissionController::class, 'store'])->defaults('type', 'news')->middleware('throttle:submit')->name('news.send.store');
Route::post('/push/subscribe', [\App\Http\Controllers\Site\PushController::class, 'subscribe'])->middleware('throttle:20,1')->name('push.subscribe');
Route::post('/push/unsubscribe', [\App\Http\Controllers\Site\PushController::class, 'unsubscribe'])->middleware('throttle:20,1')->name('push.unsubscribe');
Route::get('/search', SearchController::class)->middleware('throttle:search')->name('search');

Route::get('/robots.txt', RobotsController::class)->name('robots');
Route::get('/llms.txt', \App\Http\Controllers\Site\LlmsController::class)->name('llms');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/sitemap-news.xml', [SitemapController::class, 'news'])->name('sitemap.news');
Route::get('/feed.xml', FeedController::class)->name('feed');
