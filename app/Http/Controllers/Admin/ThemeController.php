<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Admin -> থিম ও হেডার: pick a header design, header options, colours and basic look of the whole site. */
class ThemeController extends Controller
{
    /** one-click colour sets: primary, band (video/footer strip), link hover, [header bg, header text, nav bg, nav text] */
    public const PALETTES = [
        'red' => ['লাল (ডিফল্ট)', '#c8102e', '#b3171f', '#c8102e'],
        'blue' => ['নীল', '#0b5ed7', '#0a3d91', '#0b5ed7'],
        'navy' => ['নেভি', '#1e3a8a', '#172554', '#1e3a8a'],
        'green' => ['সবুজ', '#138a5b', '#0d6b45', '#138a5b'],
        'teal' => ['টিল', '#0f766e', '#115e59', '#0f766e'],
        'orange' => ['কমলা', '#e8590c', '#c2410c', '#e8590c'],
        'purple' => ['বেগুনি', '#6d28d9', '#4c1d95', '#6d28d9'],
        'gold' => ['কালো ও সোনালি', '#d4a017', '#111418', '#b8860b', '#111418', '#ffffff', '#1b1f25', '#f1f3f5'],
    ];

    public function edit()
    {
        Gate::authorize('manage-settings');

        return view('admin.theme', [
            'styles' => config('settings.fields.header_style.options'),
            'palettes' => self::PALETTES,
            'f' => fn (string $key) => setting($key),
        ]);
    }

    public function update(Request $request, SettingsService $settings): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $color = ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $opts = fn (string $key) => array_map('strval', array_keys(config("settings.fields.$key.options")));

        $data = $request->validate([
            'header_style' => ['required', Rule::in($opts('header_style'))],
            'header_logo_height' => ['required', 'integer', 'between:32,120'],
            'nav_size' => ['required', Rule::in($opts('nav_size'))],
            'nav_align' => ['required', Rule::in($opts('nav_align'))],
            'theme_width' => ['required', Rule::in($opts('theme_width'))],
            'theme_radius' => ['required', Rule::in($opts('theme_radius'))],
            'color_primary' => ['required', ...$color],
            'color_header' => ['required', ...$color],
            'color_link_hover' => ['required', ...$color],
            'theme_header_bg' => $color, 'theme_header_text' => $color, 'theme_nav_bg' => $color, 'theme_nav_text' => $color,
        ], [], ['header_logo_height' => 'লোগোর উচ্চতা']);

        foreach (['header_sticky', 'header_show_ad', 'header_show_date', 'header_show_tagline', 'header_show_social', 'header_show_search', 'header_show_home'] as $toggle) {
            $data[$toggle] = $request->boolean($toggle);
        }
        // an unchecked "own colour" box means: use the design's default
        foreach (['theme_header_bg', 'theme_header_text', 'theme_nav_bg', 'theme_nav_text'] as $k) {
            $data[$k] = $data[$k] ?? '';
        }

        $settings->setMany($data);

        return back()->with('success', 'থিম ও হেডার সংরক্ষণ হয়েছে। সাইটে এখনই দেখা যাবে।');
    }
}
