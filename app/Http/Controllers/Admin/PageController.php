<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PageRequest;
use App\Models\Page;
use App\Support\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class PageController extends Controller
{
    public function index()
    {
        Gate::authorize('manage-pages');

        return view('admin.pages.index', ['pages' => Page::query()->ordered()->get()]);
    }

    public function create()
    {
        Gate::authorize('manage-pages');

        return view('admin.pages.form', ['page' => new Page(['is_published' => true, 'show_in_footer' => true])]);
    }

    public function store(PageRequest $request): RedirectResponse
    {
        Page::create($this->data($request) + ['position' => (int) Page::max('position') + 1]);

        return redirect()->route('admin.pages.index')->with('success', 'পেজ যোগ হয়েছে।');
    }

    public function edit(Page $page)
    {
        Gate::authorize('manage-pages');

        return view('admin.pages.form', ['page' => $page]);
    }

    public function update(PageRequest $request, Page $page): RedirectResponse
    {
        $page->update($this->data($request));

        return redirect()->route('admin.pages.index')->with('success', 'পেজ হালনাগাদ হয়েছে।');
    }

    public function destroy(Page $page): RedirectResponse
    {
        Gate::authorize('manage-pages');
        $page->delete();

        return back()->with('success', 'পেজ মুছে ফেলা হয়েছে।');
    }

    private function data(PageRequest $request): array
    {
        $v = $request->validated();

        return [
            'title' => $v['title'],
            'slug' => $v['slug'],
            'body' => HtmlSanitizer::clean($v['body']),
            'is_published' => $request->boolean('is_published'),
            'show_in_footer' => $request->boolean('show_in_footer'),
        ];
    }
}
