<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reporter;
use App\Services\ImageService;
use App\Services\PageCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Admin -> প্রতিনিধি: name, designation and photo of the people who send in the stories. */
class ReporterController extends Controller
{
    public function index()
    {
        Gate::authorize('manage-reporters');

        return view('admin.reporters.index', ['reporters' => Reporter::query()->withCount('articles')->ordered()->get()]);
    }

    public function create()
    {
        Gate::authorize('manage-reporters');

        return view('admin.reporters.form', ['reporter' => new Reporter(['is_active' => true])]);
    }

    public function store(Request $request, ImageService $images, PageCache $cache): RedirectResponse
    {
        Gate::authorize('manage-reporters');
        Reporter::create($this->data($request, $images) + ['position' => (int) Reporter::max('position') + 1]);
        $cache->flush();

        return redirect()->route('admin.reporters.index')->with('success', 'প্রতিনিধি যোগ হয়েছে।');
    }

    public function edit(Reporter $reporter)
    {
        Gate::authorize('manage-reporters');

        return view('admin.reporters.form', ['reporter' => $reporter]);
    }

    public function update(Request $request, Reporter $reporter, ImageService $images, PageCache $cache): RedirectResponse
    {
        Gate::authorize('manage-reporters');
        $reporter->update($this->data($request, $images, $reporter));
        $cache->flush(); // the name and photo show on every story of this person

        return redirect()->route('admin.reporters.index')->with('success', 'প্রতিনিধির তথ্য হালনাগাদ হয়েছে।');
    }

    public function destroy(Reporter $reporter, ImageService $images, PageCache $cache): RedirectResponse
    {
        Gate::authorize('manage-reporters');
        $images->delete($reporter->photo_path);
        $reporter->delete(); // stories stay; they fall back to showing the staff author
        $cache->flush();

        return back()->with('success', 'প্রতিনিধি মুছে ফেলা হয়েছে।');
    }

    private function data(Request $request, ImageService $images, ?Reporter $reporter = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'designation' => ['nullable', 'string', 'max:160'],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('portal.images.max_upload_kb')],
            'remove_photo' => ['nullable', 'boolean'],
        ]);
        $out = ['name' => trim($data['name']), 'designation' => filled($data['designation'] ?? null) ? trim($data['designation']) : null,
            'is_active' => $request->boolean('is_active')];

        if ($request->hasFile('photo')) {
            try {
                $out['photo_path'] = $images->storeImage($request->file('photo'), 'reporters', 400);
            } catch (\Throwable $e) {
                throw ValidationException::withMessages(['photo' => $e->getMessage()]);
            }
            $images->delete($reporter?->photo_path);
        } elseif ($request->boolean('remove_photo') && $reporter?->photo_path) {
            $images->delete($reporter->photo_path);
            $out['photo_path'] = null;
        }

        return $out;
    }
}
