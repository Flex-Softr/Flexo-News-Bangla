<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Location;
use App\Models\MenuItem;
use App\Services\NavigationService;
use App\Services\PageCache;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * মেনু বিল্ডার: the owner arranges menu > sub-menu > nested sub-menu from categories, places and links.
 * The browser sends the whole arrangement as one ordered list (each row has its depth); we validate it
 * row by row and replace the stored menu in one transaction, so a half-saved menu can never exist.
 */
class MenuController extends Controller
{
    public function edit(NavigationService $nav)
    {
        Gate::authorize('manage-categories');

        $items = $this->flatItems();

        return view('admin.menu.edit', [
            'mode' => $nav->mode(),
            'items' => $items,
            'categories' => $this->categoryTree(),
            'hasLocations' => Location::query()->exists(),
        ]);
    }

    public function update(Request $request, SettingsService $settings, PageCache $cache): RedirectResponse
    {
        Gate::authorize('manage-categories');
        $mode = $request->input('menu_mode') === 'custom' ? 'custom' : 'auto';

        if ($request->has('tree')) {
            $rows = json_decode((string) $request->input('tree'), true);
            if (! is_array($rows) || count($rows) > 200) {
                return back()->withErrors(['tree' => 'মেনুর তথ্য ঠিক নেই, পেজ রিফ্রেশ করে আবার চেষ্টা করুন।']);
            }
            $clean = $this->validated($rows);
            if (is_string($clean)) {
                return back()->withErrors(['tree' => $clean])->withInput();
            }
            DB::transaction(function () use ($clean) {
                MenuItem::query()->delete();
                $stack = []; // depth => id of the latest item on that depth
                foreach ($clean as $pos => $row) {
                    $item = MenuItem::create([
                        'parent_id' => $row['depth'] > 0 ? $stack[$row['depth'] - 1] : null,
                        'type' => $row['type'], 'ref_id' => $row['ref'], 'label' => $row['label'], 'url' => $row['url'],
                        'new_tab' => $row['new_tab'], 'is_active' => $row['active'], 'position' => $pos + 1,
                    ]);
                    $stack[$row['depth']] = $item->id;
                }
            });
        }

        $settings->setMany(['menu_mode' => $mode]);
        $cache->flush();

        return back()->with('success', $mode === 'custom' ? 'মেনু সংরক্ষণ হয়েছে। সাইটে এখনই দেখা যাবে।' : 'অটো মেনু চালু আছে (বিভাগ থেকে)। কাস্টম মেনু সংরক্ষিত আছে, চাইলে আবার চালু করা যাবে।');
    }

    /** Start the custom menu as a copy of what the auto menu shows now. */
    public function seed(NavigationService $nav, PageCache $cache): RedirectResponse
    {
        Gate::authorize('manage-categories');
        DB::transaction(function () use ($nav) {
            MenuItem::query()->delete();
            $stack = [];
            foreach ($nav->autoRows() as $pos => $r) {
                $item = MenuItem::create([
                    'parent_id' => $r['depth'] > 0 ? ($stack[$r['depth'] - 1] ?? null) : null,
                    'type' => $r['type'], 'ref_id' => $r['ref'], 'label' => $r['type'] === 'link' ? $r['label'] : null,
                    'url' => $r['type'] === 'link' ? parse_url((string) $r['url'], PHP_URL_PATH) : null,
                    'position' => $pos + 1,
                ]);
                $stack[$r['depth']] = $item->id;
            }
        });
        $cache->flush();

        return back()->with('success', 'অটো মেনুর কপি দিয়ে শুরু হয়েছে। এখন সাজান, তারপর "সংরক্ষণ" চাপুন (মোড কাস্টম রেখে)।');
    }

    /** @return list<array<string,mixed>>|string rows ready to store, or a Bangla error message */
    private function validated(array $rows): array|string
    {
        $out = [];
        $prev = -1;
        foreach ($rows as $i => $r) {
            $n = $i + 1;
            $type = $r['type'] ?? '';
            $depth = $r['depth'] ?? null;
            if (! in_array($type, ['category', 'location', 'link'], true) || ! is_int($depth) || $depth < 0 || $depth > MenuItem::MAX_DEPTH) {
                return "$n নম্বর আইটেমটি ঠিক নেই।";
            }
            if ($depth > $prev + 1) {
                return "$n নম্বর আইটেমটি এক ধাপের বেশি ভেতরে ঢুকে গেছে।";
            }
            $label = isset($r['label']) ? trim(mb_substr((string) $r['label'], 0, 100)) : '';
            $ref = null;
            $url = null;
            if ($type === 'link') {
                $url = trim((string) ($r['url'] ?? ''));
                if ($label === '' || ! preg_match('#^(https?://[^\s]+|/[^\s]*)$#u', $url) || mb_strlen($url) > 500) {
                    return "$n নম্বর লিংকে নাম ও সঠিক ঠিকানা (/ বা http:// দিয়ে শুরু) দিন।";
                }
            } else {
                $ref = (int) ($r['ref'] ?? 0);
                $exists = $type === 'category' ? Category::query()->whereKey($ref)->exists() : Location::query()->whereKey($ref)->exists();
                if (! $exists) {
                    return "$n নম্বর আইটেমের বিভাগ/লোকেশনটি আর নেই।";
                }
            }
            $out[] = ['type' => $type, 'ref' => $ref, 'label' => $label !== '' ? $label : null, 'url' => $url, 'depth' => $depth,
                'new_tab' => ! empty($r['new_tab']), 'active' => ! array_key_exists('active', $r) || ! empty($r['active'])];
            $prev = $depth;
        }

        return $out;
    }

    /** Stored items in menu order with their depth and display name, as the builder wants them. */
    private function flatItems(): array
    {
        $items = MenuItem::query()->orderBy('position')->orderBy('id')->get();
        $cats = Category::query()->pluck('name', 'id');
        $locs = Location::query()->whereIn('id', $items->where('type', 'location')->pluck('ref_id'))->get(['id', 'path']);
        $locNames = Location::labelsFor($locs);
        $depthOf = [];

        return $items->map(function (MenuItem $i) use ($cats, $locNames, &$depthOf) {
            $depth = $i->parent_id ? ($depthOf[$i->parent_id] ?? 0) + 1 : 0;
            $depthOf[$i->id] = $depth;
            $name = match ($i->type) {
                'category' => $cats[$i->ref_id] ?? '(মুছে গেছে)',
                'location' => $locNames[$i->ref_id] ?? '(মুছে গেছে)',
                default => $i->label,
            };

            return ['type' => $i->type, 'ref' => $i->ref_id, 'name' => $name, 'label' => $i->label, 'url' => $i->url,
                'new_tab' => $i->new_tab, 'active' => $i->is_active, 'depth' => $depth];
        })->values()->all();
    }

    /** @return list<array{id:int,name:string,depth:int}> */
    private function categoryTree(): array
    {
        $all = Category::query()->orderBy('position')->orderBy('name')->get(['id', 'parent_id', 'name']);
        $walk = function ($parent, int $depth) use (&$walk, $all) {
            return $all->where('parent_id', $parent)->flatMap(fn ($c) => [['id' => $c->id, 'name' => $c->name, 'depth' => $depth], ...$walk($c->id, $depth + 1)])->all();
        };

        return $walk(null, 0);
    }
}
