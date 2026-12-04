<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\FontService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Admin -> ফটো কার্ড: pick the one design (and size/font) every download and share card uses. */
class PhotoCardController extends Controller
{
    public function edit(FontService $fonts)
    {
        Gate::authorize('manage-settings');

        $sample = Article::query()->published()->with('category')->whereNotNull('image_path')->orderByDesc('published_at')->first()
            ?? Article::query()->published()->with('category')->orderByDesc('published_at')->first();

        return view('admin.photocard', [
            'templates' => config('settings.fields.card_template.options'),
            'sizes' => config('settings.fields.card_size.options'),
            'fonts' => $fonts->grouped(),
            'sample' => $sample?->cardData() ?? [
                'title' => 'কৃষকের ছেলে এখন নাসার গবেষণা দলে, গ্রামজুড়ে আনন্দ', 'category' => 'সাফল্যের গল্প', 'date' => bn_fulldate(now()),
                'image' => null, 'site' => setting('site_name'), 'host' => parse_url(url('/'), PHP_URL_HOST),
                'logo' => upload_url(setting('logo')), 'logoLight' => upload_url(setting('logo_dark')), 'dateFull' => bn_fulldate(now()), 'color' => setting('color_primary'),
            ],
        ]);
    }

    public function update(Request $request, SettingsService $settings, FontService $fonts): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $data = $request->validate([
            'card_template' => ['required', Rule::in(array_keys(config('settings.fields.card_template.options')))],
            'card_size' => ['required', Rule::in(array_keys(config('settings.fields.card_size.options')))],
            'card_font' => ['required', Rule::in(array_keys($fonts->all()))],
            'card_cta' => ['nullable', 'string', 'max:40'],
        ]);

        $settings->setMany($data);

        return back()->with('success', 'ডিফল্ট ফটো কার্ড সংরক্ষণ হয়েছে। এখন থেকে সব জায়গায় এটিই ডাউনলোড ও শেয়ার হবে।');
    }
}
