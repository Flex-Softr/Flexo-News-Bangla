<?php

namespace App\Models;

use App\Enums\AdSlot;
use App\Services\ImageService;
use App\Services\PageCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'slot', 'type', 'image_path', 'link_url', 'new_tab', 'code', 'is_active', 'starts_at', 'ends_at', 'position'])]
class Ad extends Model
{
    protected function casts(): array
    {
        return [
            'slot' => AdSlot::class,
            'new_tab' => 'boolean',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /** Active AND inside its (optional) start/end dates. */
    public function scopeRunning(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    public function getImageUrlAttribute(): ?string
    {
        return upload_url($this->image_path);
    }

    public function getStatusLabelAttribute(): string
    {
        return match (true) {
            ! $this->is_active => 'বন্ধ',
            $this->ends_at && $this->ends_at->isPast() => 'মেয়াদ শেষ',
            $this->starts_at && $this->starts_at->isFuture() => 'শিডিউলড',
            default => 'চলছে',
        };
    }

    protected static function booted(): void
    {
        static::saved(fn () => app(PageCache::class)->flush());
        static::deleted(function (Ad $ad) {
            app(ImageService::class)->delete($ad->image_path);
            app(PageCache::class)->flush();
        });
    }
}
