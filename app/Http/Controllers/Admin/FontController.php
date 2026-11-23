<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomFont;
use App\Services\FontService;
use App\Services\PageCache;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/** Admin -> ফন্ট: see every available font and upload extra ones (e.g. a client's own brand font). */
class FontController extends Controller
{
    public function index(FontService $fonts)
    {
        Gate::authorize('manage-settings');

        return view('admin.fonts.index', ['fonts' => $fonts->all(), 'custom' => CustomFont::query()->orderBy('id')->get()]);
    }

    public function store(Request $request, FontService $fonts, PageCache $cache): RedirectResponse
    {
        Gate::authorize('manage-settings');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'file' => ['required', 'file', 'max:4096'],
        ], [], ['name' => 'ফন্টের নাম', 'file' => 'ফন্ট ফাইল']);

        // Fonts have no reliable MIME type, so check the file's own signature instead of its name.
        $file = $request->file('file');
        $head = (string) file_get_contents($file->getRealPath(), false, null, 0, 4);
        $format = match (true) {
            $head === 'wOF2' => 'woff2',
            $head === 'wOFF' => 'woff',
            $head === "\x00\x01\x00\x00" || $head === 'true' => 'truetype',
            $head === 'OTTO' => 'opentype',
            default => null,
        };
        if (! $format) {
            return back()->withInput()->withErrors(['file' => 'এটি বৈধ ফন্ট ফাইল নয়। .woff2, .woff, .ttf বা .otf দিন।']);
        }

        $path = 'fonts/'.bin2hex(random_bytes(8)).'.'.($format === 'truetype' ? 'ttf' : ($format === 'opentype' ? 'otf' : $format));
        Storage::disk('uploads')->put($path, file_get_contents($file->getRealPath()));
        CustomFont::create(['name' => $data['name'], 'path' => $path, 'format' => $format]);

        $fonts->forget();
        $cache->flush();

        return back()->with('success', 'ফন্ট যোগ হয়েছে। এখন সাইট সেটিংস ও ফটো কার্ডের ড্রপডাউনে পাবেন।');
    }

    public function destroy(CustomFont $font, FontService $fonts, SettingsService $settings, PageCache $cache): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $inUse = collect(['font_body', 'font_heading', 'font_secondary', 'card_font'])
            ->contains(fn ($k) => $settings->get($k) === $font->key());
        if ($inUse) {
            return back()->withErrors(['font' => 'এই ফন্টটি এখন ব্যবহার হচ্ছে। আগে অন্য ফন্ট সিলেক্ট করুন।']);
        }

        Storage::disk('uploads')->delete($font->path);
        $font->delete();
        $fonts->forget();
        $cache->flush();

        return back()->with('success', 'ফন্ট মুছে ফেলা হয়েছে।');
    }
}
