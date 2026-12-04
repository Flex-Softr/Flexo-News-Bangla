<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PageCache;
use App\Services\SettingsService;
use App\Support\Sidebar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Admin -> সাইডবার: which widgets, in what order, on which pages, on which side. */
class SidebarController extends Controller
{
    public function edit()
    {
        Gate::authorize('manage-categories');

        return view('admin.sidebar.edit', ['widgets' => Sidebar::widgets(), 'defs' => Sidebar::WIDGETS, 'pages' => Sidebar::PAGES]);
    }

    public function update(Request $request, SettingsService $settings, PageCache $cache): RedirectResponse
    {
        Gate::authorize('manage-categories');

        $data = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['string'],
            'on' => ['nullable', 'array'],
            'position' => ['required', Rule::in(['right', 'left'])],
        ]);

        // the form rows are in the order the editor dragged them to
        $list = [];
        foreach ($data['order'] as $key) {
            if (isset(Sidebar::WIDGETS[$key]) && ! in_array($key, array_column($list, 'key'), true)) {
                $list[] = ['key' => $key, 'on' => ! empty($data['on'][$key])];
            }
        }

        $values = ['sidebar_widgets' => json_encode($list), 'sidebar_position' => $data['position']];
        foreach (array_keys(Sidebar::PAGES) as $page) {
            $values['sidebar_on_'.$page] = $request->boolean('page_'.$page);
        }
        $settings->setMany($values);
        $cache->flush();

        return back()->with('success', 'সাইডবারের সাজানো সংরক্ষণ হয়েছে।');
    }
}
