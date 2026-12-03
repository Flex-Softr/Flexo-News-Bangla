<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Location;
use App\Services\HomepageService;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

/** আর্কাইভ: old stories by date range, place and category (all optional, any combination). */
class ArchiveController extends Controller
{
    public function __invoke(Request $request, HomepageService $home)
    {
        // Public pages have no session, so a bad value is simply ignored instead of redirecting back with errors.
        $f = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:120'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'location' => ['nullable', 'integer'],
            'category' => ['nullable', 'integer'],
        ])->valid();

        $location = ! empty($f['location']) ? Location::query()->active()->find((int) $f['location']) : null;
        $category = ! empty($f['category']) ? Category::query()->find((int) $f['category']) : null;
        $term = trim((string) ($f['q'] ?? ''));
        $like = '%'.addcslashes($term, '%_\\').'%';
        $searched = collect($f)->filter()->isNotEmpty();

        $articles = null;
        if ($searched) {
            $articles = Article::query()->forListing()->latestPublished()
                ->when(mb_strlen($term) >= 2, fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('excerpt', 'like', $like)))
                ->when(! empty($f['date_from']), fn ($q) => $q->where('published_at', '>=', Carbon::parse($f['date_from'], config('app.timezone'))->startOfDay()))
                ->when(! empty($f['date_to']), fn ($q) => $q->where('published_at', '<=', Carbon::parse($f['date_to'], config('app.timezone'))->endOfDay()))
                ->when($location, fn ($q) => $q->inLocations($location->treeIds()))
                ->when($category, fn ($q) => $q->inCategories($category->treeIds()))
                ->paginate(per_page('search'))->withQueryString();
        }

        return view('site.archive', [
            'articles' => $articles,
            'f' => $f,
            'location' => $location,
            'category' => $category,
            'mostRead' => $home->mostRead(),
            'seo' => Seo::page('আর্কাইভ', 'তারিখ, এলাকা ও বিভাগ ধরে পুরোনো সংবাদ খুঁজুন', route('archive'), noindex: $searched),
        ]);
    }
}
