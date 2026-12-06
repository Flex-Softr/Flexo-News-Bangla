<?php

namespace App\Http\Controllers\Admin;

use App\Enums\HomeLayout;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Location;
use App\Services\SettingsService;
use App\Services\PageCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * "হোম সাজান": order, design and size of every category block on the home page,
 * edited together on one screen.
 */
class HomeLayoutController extends Controller
{
    public function edit()
    {
        Gate::authorize('manage-categories');

        return view('admin.home.edit', [
            // Only real blocks: main categories (+ a sub-category only if it was switched on as its own block).
            // Sub-categories are already inside their parent's block, so they are not listed again.
            // Switched-on blocks first (in home order), switched-off ones below.
            'blocks' => Category::query()->with('parent:id,name')
                ->where(fn ($q) => $q->whereNull('parent_id')->orWhere('show_on_home', true))
                ->orderByDesc('show_on_home')->orderBy('home_position')->orderBy('id')->get(),
            'subCount' => Category::query()->whereNotNull('parent_id')->selectRaw('parent_id, count(*) c')->groupBy('parent_id')->pluck('c', 'parent_id'),
            'layouts' => HomeLayout::options(),
            'locOptions' => $this->locationOptions(),
        ]);
    }

    /** @return array<int, string> places the widget can start from (top two levels), id => "খুলনা › খুলনা" */
    private function locationOptions(): array
    {
        return Location::labelsFor(Location::query()->where('depth', '<=', 1)->orderBy('path')->limit(300)->get(['id', 'path']));
    }

    public function update(Request $request, PageCache $cache, SettingsService $settings): RedirectResponse
    {
        Gate::authorize('manage-categories');

        $data = $request->validate([
            'blocks' => ['required', 'array', 'max:200'],
            'blocks.*.layout' => ['required', Rule::enum(HomeLayout::class)],
            'blocks.*.limit' => ['required', 'integer', 'min:1', 'max:12'],
            'blocks.*.color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'home_loc_title' => ['nullable', 'string', 'max:60'],
            'home_loc_root' => ['nullable', 'integer', 'min:0'],
            'home_loc_style' => ['sometimes', Rule::in(['tabs', 'filter'])],
            'home_loc_after' => ['sometimes', 'integer', 'min:0', 'max:50'],
            'home_loc_limit' => ['sometimes', 'integer', 'min:3', 'max:12'],
        ]);

        // PHP keeps the order the browser sent -> that order IS the new home order.
        $position = 0;
        foreach ($data['blocks'] as $id => $block) {
            Category::query()->whereKey((int) $id)->toBase()->update([
                'home_position' => ++$position,
                'home_layout' => $block['layout'],
                'home_limit' => (int) $block['limit'],
                // a colour equal to the theme colour is stored as "follow the theme", so changing the theme colour later still works
                'color' => ($block['color'] ?? null) && strcasecmp($block['color'], (string) setting('color_primary')) !== 0 ? $block['color'] : null,
                'show_on_home' => $request->boolean("blocks.$id.show"),
            ]);
        }

        if ($request->has('home_loc_style')) {
            $root = (int) ($data['home_loc_root'] ?? 0);
            $settings->setMany([
                'home_loc_enabled' => $request->boolean('home_loc_enabled'),
                'home_loc_title' => $data['home_loc_title'] ?: 'এলাকার খবর',
                'home_loc_root' => Location::query()->whereKey($root)->exists() ? $root : 0,
                'home_loc_style' => $data['home_loc_style'],
                'home_loc_after' => (int) $data['home_loc_after'],
                'home_loc_limit' => (int) $data['home_loc_limit'],
            ]);
        }
        $cache->flush();

        return back()->with('success', 'হোম পেজের সাজানো সংরক্ষণ হয়েছে।');
    }
}
