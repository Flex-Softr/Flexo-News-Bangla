<?php

namespace App\Models;

use App\Services\PageCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/** A place in the location tree. Keep `path`/`depth` in sync through App\Services\LocationTree. */
class Location extends Model
{
    use HasFactory;

    protected $fillable = ['parent_id', 'name', 'slug', 'path', 'depth', 'position', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        $flush = fn () => app(PageCache::class)->flush();
        static::saved($flush);
        static::deleted($flush);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('id');
    }

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_location');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getUrlAttribute(): string
    {
        return route('location.show', ['location' => $this->slug]);
    }

    /** Name of the level this place sits on, e.g. depth 1 => "জেলা" (editable on the locations page). */
    public function getLevelNameAttribute(): string
    {
        return self::levelNames()[$this->depth] ?? 'এলাকা';
    }

    /** @return list<string> */
    public static function levelNames(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) setting('location_levels'))), 'strlen'));
    }

    /** This place's id plus every place below it. */
    public function treeIds(): array
    {
        return self::query()->where('path', 'like', $this->path.'%')->pluck('id')->all();
    }

    /** Ancestors from the top down, then this place. @return Collection<int, Location> */
    public function trail(): Collection
    {
        $ids = array_values(array_filter(explode(',', $this->path)));
        $all = self::query()->whereIn('id', $ids)->get(['id', 'name', 'slug', 'depth'])->keyBy('id');

        return collect($ids)->map(fn ($id) => $all->get((int) $id))->filter()->values();
    }

    /**
     * "খুলনা › খুলনা › দাকোপ" for many places with a single query.
     *
     * @param  iterable<Location>  $places  must have id + path loaded
     * @return array<int, string> id => label
     */
    public static function labelsFor(iterable $places): array
    {
        $places = collect($places);
        $ids = $places->flatMap(fn ($l) => array_filter(explode(',', $l->path)))->unique()->all();
        $names = self::query()->whereIn('id', $ids)->pluck('name', 'id');

        return $places->mapWithKeys(fn ($l) => [$l->id => collect(array_filter(explode(',', $l->path)))
            ->map(fn ($id) => $names[(int) $id] ?? '')->implode(' › ')])->all();
    }

    /**
     * Drop-down levels for the cascade picker: one list per level on the way to $selected
     * (siblings, with the chosen one marked), plus a final list of its children. With nothing
     * selected: just the top level.
     *
     * @return list<array{options: Collection, selected: ?int}>
     */
    public static function cascade(?self $selected, ?self $root = null): array
    {
        $levels = [];
        $trail = $selected ? $selected->trail() : collect();
        $parentId = $root?->id;
        // when a root is fixed, start below it
        $ids = $trail->pluck('id')->all();
        if ($root) {
            $cut = array_search($root->id, $ids, true);
            $ids = $cut === false ? [] : array_slice($ids, $cut + 1);
        }
        foreach ($ids as $id) {
            $levels[] = ['options' => self::query()->active()->where('parent_id', $parentId)->orderBy('position')->orderBy('id')->get(['id', 'name']), 'selected' => $id];
            $parentId = $id;
        }
        $levels[] = ['options' => self::query()->active()->where('parent_id', $parentId)->orderBy('position')->orderBy('id')->get(['id', 'name']), 'selected' => null];

        return array_values(array_filter($levels, fn ($l) => $l['options']->isNotEmpty()));
    }

    /** "খুলনা বিভাগ › খুলনা › দাকোপ" */
    public function fullName(): string
    {
        return $this->trail()->pluck('name')->implode(' › ');
    }
}
