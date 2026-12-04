<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Location;
use App\Models\MenuItem;

/**
 * The header menu as a plain nested array (so it caches safely):
 *   [['label' => 'খেলা', 'url' => '...', 'new_tab' => false, 'children' => [...]], ...]
 *
 * menu_mode "auto"   : built from the categories (parent -> sub-categories), plus "ভিডিও".
 * menu_mode "custom" : built from the items the owner arranged in the menu builder.
 */
class NavigationService
{
    public function __construct(private readonly PageCache $cache) {}

    /** @return list<array{label:string,url:string,new_tab:bool,children:list<array<string,mixed>>}> */
    public function tree(): array
    {
        return $this->cache->remember('nav-tree-'.$this->mode(), config('portal.cache.data_ttl'),
            fn () => $this->mode() === 'custom' ? $this->custom() : $this->auto());
    }

    public function mode(): string
    {
        return setting('menu_mode') === 'custom' ? 'custom' : 'auto';
    }

    /** Is this node, or anything below it, the page being viewed? (decided at render time) */
    public static function isActive(array $node): bool
    {
        $here = rtrim(request()->url(), '/');
        $self = rtrim(str_starts_with($node['url'], '/') ? url($node['url']) : $node['url'], '/');
        if ($self !== '' && $self === $here) {
            return true;
        }
        foreach ($node['children'] as $child) {
            if (self::isActive($child)) {
                return true;
            }
        }

        return false;
    }

    /** The auto menu, as flat rows the builder can start from: [type, ref, label, depth]. */
    public function autoRows(): array
    {
        $rows = [];
        $walk = function (array $nodes, int $depth) use (&$walk, &$rows) {
            foreach ($nodes as $n) {
                $rows[] = ['type' => $n['ref'] ? 'category' : 'link', 'ref' => $n['ref'], 'label' => $n['label'], 'url' => $n['ref'] ? null : $n['url'], 'depth' => $depth];
                $walk($n['children'], min($depth + 1, MenuItem::MAX_DEPTH));
            }
        };
        $walk($this->autoNodes(), 0);

        return $rows;
    }

    private function auto(): array
    {
        $strip = function (array $nodes) use (&$strip) {
            return array_map(fn ($n) => ['label' => $n['label'], 'url' => $n['url'], 'new_tab' => false, 'children' => $strip($n['children'])], $nodes);
        };

        return $strip($this->autoNodes());
    }

    /** @return list<array{ref:?int,label:string,url:string,children:array}> */
    private function autoNodes(): array
    {
        $all = Category::query()->where('show_in_menu', true)->orderBy('position')->orderBy('id')->get(['id', 'parent_id', 'name', 'slug']);
        $ids = $all->modelKeys();
        $build = function ($parentId, int $depth) use (&$build, $all) {
            return $all->where('parent_id', $parentId)->map(fn (Category $c) => [
                'ref' => $c->id, 'label' => $c->name, 'url' => $c->url,
                'children' => $depth < MenuItem::MAX_DEPTH ? $build($c->id, $depth + 1) : [],
            ])->values()->all();
        };
        // a sub-category whose parent is hidden from the menu moves up to the top level
        $roots = $all->filter(fn (Category $c) => ! $c->parent_id || ! in_array($c->parent_id, $ids, true));
        $nodes = $roots->map(fn (Category $c) => ['ref' => $c->id, 'label' => $c->name, 'url' => $c->url, 'children' => $build($c->id, 1)])->values()->all();
        if (setting('menu_latest_show')) {
            array_unshift($nodes, ['ref' => null, 'label' => (string) (setting('menu_latest_label') ?: 'সর্বশেষ'), 'url' => route('latest'), 'children' => []]);
        }
        if (setting('menu_videos_show')) {
            $nodes[] = ['ref' => null, 'label' => 'ভিডিও', 'url' => route('videos'), 'children' => []];
        }

        return $nodes;
    }

    private function custom(): array
    {
        $items = MenuItem::query()->where('is_active', true)->orderBy('position')->orderBy('id')->get();
        $cats = Category::query()->whereIn('id', $items->where('type', 'category')->pluck('ref_id'))->get()->keyBy('id');
        $locs = Location::query()->active()->whereIn('id', $items->where('type', 'location')->pluck('ref_id'))->get()->keyBy('id');

        $resolve = function (MenuItem $i) use ($cats, $locs): ?array {
            $target = match ($i->type) {
                'category' => $cats->get($i->ref_id),
                'location' => $locs->get($i->ref_id),
                default => null,
            };
            if ($i->type === 'link') {
                return $i->url ? ['label' => (string) $i->label, 'url' => $i->url] : null;
            }

            return $target ? ['label' => $i->label ?: $target->name, 'url' => $target->url] : null;
        };

        $build = function (?int $parent) use (&$build, $items, $resolve): array {
            $out = [];
            foreach ($items->where('parent_id', $parent) as $i) {
                if ($node = $resolve($i)) {
                    $out[] = $node + ['new_tab' => $i->new_tab, 'children' => $build($i->id)];
                }
            }

            return $out;
        };

        return $build(null);
    }
}
