<?php

namespace App\Http\Controllers\Admin;

use App\Enums\HomeLayout;
use App\Http\Controllers\Controller;
use App\Models\Category;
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
            'blocks' => Category::query()->orderBy('home_position')->orderBy('id')->get(),
            'layouts' => HomeLayout::options(),
        ]);
    }

    public function update(Request $request, PageCache $cache): RedirectResponse
    {
        Gate::authorize('manage-categories');

        $data = $request->validate([
            'blocks' => ['required', 'array', 'max:200'],
            'blocks.*.layout' => ['required', Rule::enum(HomeLayout::class)],
            'blocks.*.limit' => ['required', 'integer', 'min:1', 'max:12'],
            'blocks.*.color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        // PHP keeps the order the browser sent -> that order IS the new home order.
        $position = 0;
        foreach ($data['blocks'] as $id => $block) {
            Category::query()->whereKey((int) $id)->toBase()->update([
                'home_position' => ++$position,
                'home_layout' => $block['layout'],
                'home_limit' => (int) $block['limit'],
                'color' => $block['color'] ?? null,
                'show_on_home' => $request->boolean("blocks.$id.show"),
            ]);
        }

        $cache->flush();

        return back()->with('success', 'হোম পেজের সাজানো সংরক্ষণ হয়েছে।');
    }
}
