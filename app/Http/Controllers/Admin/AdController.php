<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdSlot;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdRequest;
use App\Models\Ad;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class AdController extends Controller
{
    public function __construct(private readonly ImageService $images) {}

    public function index()
    {
        Gate::authorize('manage-ads');

        return view('admin.ads.index', [
            'ads' => Ad::query()->orderBy('slot')->orderBy('position')->orderBy('id')->get(),
        ]);
    }

    public function create()
    {
        Gate::authorize('manage-ads');

        return view('admin.ads.form', ['ad' => new Ad(['type' => 'image', 'is_active' => true, 'new_tab' => true, 'slot' => AdSlot::tryFrom((string) request('slot'))?->value ?? AdSlot::HomeBetween->value])]);
    }

    public function store(AdRequest $request): RedirectResponse
    {
        return $this->save($request, new Ad(['position' => 0]), 'বিজ্ঞাপন যোগ হয়েছে।');
    }

    public function edit(Ad $ad)
    {
        Gate::authorize('manage-ads');

        return view('admin.ads.form', ['ad' => $ad]);
    }

    public function update(AdRequest $request, Ad $ad): RedirectResponse
    {
        return $this->save($request, $ad, 'বিজ্ঞাপন হালনাগাদ হয়েছে।');
    }

    public function destroy(Ad $ad): RedirectResponse
    {
        Gate::authorize('manage-ads');
        $ad->delete();

        return back()->with('success', 'বিজ্ঞাপন মুছে ফেলা হয়েছে।');
    }

    private function save(AdRequest $request, Ad $ad, string $message): RedirectResponse
    {
        $data = $request->validated();
        $isCode = $data['type'] === 'code';

        $ad->fill([
            'title' => $data['title'],
            'slot' => $data['slot'],
            'type' => $data['type'],
            'link_url' => $isCode ? null : ($data['link_url'] ?? null),
            'new_tab' => $request->boolean('new_tab'),
            'code' => $isCode ? $data['code'] : null,
            'is_active' => $request->boolean('is_active'),
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
        ]);

        try {
            if (! $isCode && $request->hasFile('image')) {
                $this->images->delete($ad->image_path);
                $ad->image_path = $this->images->storeImage($request->file('image'), 'ads', 1200);
            } elseif (! $isCode && $request->filled('image_media')) {
                $ad->image_path = app(\App\Services\MediaService::class)->pathFor($request->input('image_media')) ?? $ad->image_path;
            }
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['image' => $e->getMessage()]);
        }

        $ad->save();

        return redirect()->route('admin.ads.index')->with('success', $message);
    }
}
