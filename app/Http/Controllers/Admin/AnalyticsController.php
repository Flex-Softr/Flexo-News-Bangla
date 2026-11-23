<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Admin -> অ্যানালিটিক্স: what readers actually read, from our own daily counters (article_stats). */
class AnalyticsController extends Controller
{
    public function __invoke(Request $request)
    {
        abort_unless($request->user()->isNewsDesk(), 403);

        $range = in_array((int) $request->query('range'), [1, 7, 30], true) ? (int) $request->query('range') : 7;
        $from = now()->subDays($range - 1)->toDateString();

        $base = fn () => DB::table('article_stats')->where('article_stats.day', '>=', $from);
        $sums = 'sum(article_stats.views) as views, sum(article_stats.card_downloads) as cards, sum(article_stats.shares) as shares';

        $totals = $base()->selectRaw($sums)->first();

        $perDay = $base()->selectRaw('day, sum(views) as views')->groupBy('day')->pluck('views', 'day');
        $daily = collect(range($range - 1, 0))->map(function ($ago) use ($perDay) {
            $day = now()->subDays($ago)->toDateString();

            return ['day' => $day, 'views' => (int) ($perDay[$day] ?? 0)];
        });

        $top = $base()->join('articles', 'articles.id', '=', 'article_stats.article_id')
            ->selectRaw('articles.id, articles.title, articles.views_count, '.$sums)
            ->groupBy('articles.id', 'articles.title', 'articles.views_count')
            ->orderByDesc('views')->limit(15)->get();

        $byCategory = $base()->join('articles', 'articles.id', '=', 'article_stats.article_id')
            ->join('categories', 'categories.id', '=', 'articles.category_id')
            ->selectRaw('categories.name as label, '.$sums)->groupBy('categories.id', 'categories.name')
            ->orderByDesc('views')->limit(10)->get();

        $byAuthor = $base()->join('articles', 'articles.id', '=', 'article_stats.article_id')
            ->join('users', 'users.id', '=', 'articles.user_id')
            ->selectRaw('users.name as label, '.$sums)->groupBy('users.id', 'users.name')
            ->orderByDesc('views')->limit(10)->get();

        return view('admin.analytics', compact('range', 'totals', 'daily', 'top', 'byCategory', 'byAuthor'));
    }
}
