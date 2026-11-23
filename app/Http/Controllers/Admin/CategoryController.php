<?php

namespace App\Http\Controllers\Admin;

use App\Enums\HomeLayout;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;

class CategoryController extends Controller
{
    public function index()
    {
        $all = Category::query()->withCount('articles')->orderBy('position')->orderBy('id')->get();

        // Two-level tree for the sortable list: each parent followed by its children.
        $rows = $all->whereNull('parent_id')->flatMap(
            fn (Category $parent) => $all->where('parent_id', $parent->id)->prepend($parent)
        )->values();

        return view('admin.categories.index', ['rows' => $rows, 'parents' => $all->whereNull('parent_id')]);
    }

    public function create()
    {
        return view('admin.categories.form', $this->formData(new Category([
            'show_in_menu' => true, 'show_on_home' => true, 'home_layout' => HomeLayout::LeadSide, 'home_limit' => 5,
        ])));
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $this->attributes($request);
        $data['position'] = ((int) Category::max('position')) + 1;
        $data['home_position'] = ((int) Category::max('home_position')) + 1;
        Category::create($data);

        return redirect()->route('admin.categories.index')->with('success', 'বিভাগ যোগ করা হয়েছে।');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', $this->formData($category));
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
        if ($category->children()->exists()) {
            return back()->withErrors(['category' => 'এই বিভাগের সাব-বিভাগ আছে। আগে সেগুলো সরান বা মুছুন।']);
        }

        $category->delete();

        return back()->with('success', 'বিভাগ মুছে ফেলা হয়েছে।');
    }

    /** @return array<string, mixed> */
    private function formData(Category $category): array
    {
        return [
            'category' => $category,
            'parents' => Category::query()->whereNull('parent_id')->whereKeyNot($category->id ?? 0)->orderBy('position')->get(['id', 'name']),
            'layouts' => HomeLayout::options(),
        ];
    }

    /** @return array<string, mixed> */
    private function attributes(CategoryRequest $request): array
    {
        $data = $request->validated();
        $data['slug'] = filled($data['slug'] ?? null) ? Slug::make($data['slug'], 100) : Slug::make($data['name'], 100);
        $data['parent_id'] = $request->filled('parent_id') ? $request->integer('parent_id') : null;
        $data['show_in_menu'] = $request->boolean('show_in_menu');
        $data['show_on_home'] = $request->boolean('show_on_home');
        $data['home_layout'] = $data['home_layout'] ?? HomeLayout::LeadSide->value;
        $data['home_limit'] = (int) ($data['home_limit'] ?? 5);
        $data['color'] = $data['color'] ?? null;
        unset($data['position']); // order is changed by drag & drop, not typed numbers

        return $data;
    }
}
