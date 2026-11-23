<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Location;
use App\Services\HomepageService;
use App\Support\Seo;
use Illuminate\Http\JsonResponse;

class LocationController extends Controller
{
    /** /location/khulna : stories of this place and everything below it. */
    public function show(Location $location, HomepageService $home)
    {
        abort_unless($location->is_active, 404);

        $articles = Article::query()->forListing()->latestPublished()
            ->inLocations($location->treeIds())
            ->paginate(per_page('category'));

        return view('site.location', [
            'location' => $location,
            'trail' => $location->trail(),
            'children' => $location->children()->active()->get(['id', 'name', 'slug']),
            'articles' => $articles,
            'mostRead' => $home->mostRead(),
            'seo' => Seo::page($location->name, $location->name.'-এর সর্বশেষ সংবাদ', $location->url),
        ]);
    }

    /**
     * Called by public/js/location.js (tabs, filter and the archive drop-downs).
     * No id = the top level. Cached like any page, so it costs nothing on a busy day.
     */
    public function feed(HomepageService $home, ?int $id = null): JsonResponse
    {
        if (! $id) {
            $top = Location::query()->active()->where('parent_id', null)->orderBy('position')->orderBy('id')->get(['id', 'name']);

            return response()->json(['id' => 0, 'name' => '', 'url' => '', 'parent' => null, 'children' => $top->map->only(['id', 'name']), 'html' => '']);
        }

        $location = Location::query()->active()->findOrFail($id);
        $feed = $home->locationFeed($location);
        $parent = $location->parent_id ? Location::query()->find($location->parent_id, ['id', 'name']) : null;

        return response()->json([
            'id' => $location->id,
            'name' => $location->name,
            'url' => $location->url,
            'parent' => $parent?->only(['id', 'name']),
            'children' => $feed['children']->map->only(['id', 'name'])->values(),
            'html' => view('partials.location-list', ['articles' => $feed['articles'], 'location' => $location])->render(),
        ]);
    }
}
