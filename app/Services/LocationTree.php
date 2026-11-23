<?php

namespace App\Services;

use App\Models\Location;
use App\Support\Slug;
use Illuminate\Support\Facades\DB;

/**
 * Creates / moves places and keeps `path`, `depth` and unique slugs right.
 * Every screen (form, CSV import, default data) goes through here, so the rules live in one place.
 */
class LocationTree
{
    public const MAX_DEPTH = 7;

    public function create(string $name, ?Location $parent, bool $active = true): Location
    {
        $name = trim($name);
        $depth = $parent ? $parent->depth + 1 : 0;
        if ($depth >= self::MAX_DEPTH) {
            throw new \DomainException('সর্বোচ্চ '.self::MAX_DEPTH.' স্তর পর্যন্ত লোকেশন বানানো যায়।');
        }

        return DB::transaction(function () use ($name, $parent, $depth, $active) {
            $loc = Location::create([
                'parent_id' => $parent?->id,
                'name' => $name,
                'slug' => $this->uniqueSlug($name, $parent),
                'path' => ',',
                'depth' => $depth,
                'position' => (int) Location::query()->where('parent_id', $parent?->id)->max('position') + 1,
                'is_active' => $active,
            ]);
            $loc->forceFill(['path' => ($parent?->path ?? ',').$loc->id.','])->saveQuietly();

            return $loc;
        });
    }

    /** Finds a child by exact name (case-insensitive) or creates it. */
    public function firstOrCreate(string $name, ?Location $parent): Location
    {
        $found = Location::query()->where('parent_id', $parent?->id)->whereRaw('lower(name) = ?', [mb_strtolower(trim($name))])->first();

        return $found ?? $this->create($name, $parent);
    }

    /** Renames; the slug is kept so existing links never break. */
    public function rename(Location $loc, string $name): void
    {
        $loc->update(['name' => trim($name)]);
    }

    private function uniqueSlug(string $name, ?Location $parent): string
    {
        $base = Slug::make($name);
        $candidates = array_filter([$base, $parent ? $base.'-'.$parent->slug : null]);
        foreach ($candidates as $c) {
            if (! Location::query()->where('slug', $c)->exists()) {
                return mb_substr($c, 0, 150);
            }
        }
        $i = 2;
        while (Location::query()->where('slug', mb_substr($base, 0, 140).'-'.$i)->exists()) {
            $i++;
        }

        return mb_substr($base, 0, 140).'-'.$i;
    }
}
