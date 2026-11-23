<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories.index', [
            'categories' => Category::query()->withCount('articles')->orderBy('position')->orderBy('id')->get(),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        Category::create($this->attributes($request));

        return back()->with('success', 'বিভাগ যোগ করা হয়েছে।');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.edit', ['category' => $category]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($this->attributes($request));

        return redirect()->route('admin.categories.index')->with('success', 'বিভাগ হালনাগাদ হয়েছে।');
    }

    public function destroy(Category $category): RedirectResponse
    {
        // Articles reference categories (foreign key). Never delete a used one.
        if ($category->articles()->withTrashed()->exists()) {
            return back()->withErrors(['category' => 'এই বিভাগে সংবাদ আছে, তাই মোছা যাবে না। আগে সংবাদগুলো অন্য বিভাগে সরান।']);
        }

        $category->delete();

        return back()->with('success', 'বিভাগ মুছে ফেলা হয়েছে।');
    }

    /** @return array<string, mixed> */
    private function attributes(CategoryRequest $request): array
    {
        $data = $request->validated();
        $data['slug'] = filled($data['slug'] ?? null) ? Slug::make($data['slug'], 100) : Slug::make($data['name'], 100);
        $data['position'] = (int) ($data['position'] ?? 0);
        $data['show_in_menu'] = $request->boolean('show_in_menu');
        $data['show_on_home'] = $request->boolean('show_on_home');

        return $data;
    }
}
