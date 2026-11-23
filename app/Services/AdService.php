<?php

namespace App\Services;

use App\Enums\AdSlot;
use App\Models\Ad;
use Illuminate\Support\Collection;

/**
 * Finds the ads to show in a slot. Running ads (active + inside their date range)
 * are cached per slot together with the page cache, so ads never cost a query
 * on a cached page. Expired campaigns disappear when the cache version rolls
 * over (every content change) or when the short data TTL ends.
 */
class AdService
{
    public function __construct(private readonly PageCache $cache) {}

    /**
     * @param  int  $index  position counter for "rotate" slots (0,1,2...) so a
     *                      list of banners is cycled down the page
     * @return Collection<int, Ad>
     */
    public function forSlot(AdSlot|string $slot, int $index = 0): Collection
    {
        $slot = $slot instanceof AdSlot ? $slot : AdSlot::from($slot);

        $ads = $this->cache->remember('ads:'.$slot->value, 300, fn () => Ad::query()
            ->running()->where('slot', $slot->value)
            ->orderBy('position')->orderBy('id')->get());

        if ($ads->isEmpty() || $slot->mode() === 'all') {
            return $ads;
        }

        return collect([$ads[$index % $ads->count()]]);
    }
}
