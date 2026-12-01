<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'slug', 'body', 'is_published', 'show_in_footer', 'position'])]
class Page extends Model
{
    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'show_in_footer' => 'boolean'];
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }

    public function getUrlAttribute(): string
    {
        return route('page.show', $this->slug);
    }

    protected static function booted(): void
    {
        static::saved(fn () => app(\App\Services\PageCache::class)->flush());
        static::deleted(fn () => app(\App\Services\PageCache::class)->flush());
    }
}
