<?php

namespace App\Models;

use App\Services\ImageService;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'provider', 'video_url', 'video_id', 'thumbnail_path', 'description', 'is_published', 'show_on_home', 'position', 'published_at'])]
class Video extends Model
{
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'show_on_home' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    /** Manual order first (drag & drop in admin), newest as tie-breaker. */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderByDesc('published_at')->orderByDesc('id');
    }

    public function getUrlAttribute(): string
    {
        return route('video.show', ['video' => $this->id, 'slug' => Slug::make($this->title, 80)]);
    }

    public function getThumbUrlAttribute(): ?string
    {
        if ($this->thumbnail_path) {
            return upload_url($this->thumbnail_path);
        }

        return $this->provider === 'youtube' && $this->video_id
            ? "https://i.ytimg.com/vi/{$this->video_id}/hqdefault.jpg"
            : null;
    }

    /** iframe src. youtube-nocookie = no tracking cookies until the visitor presses play. */
    public function getEmbedUrlAttribute(): string
    {
        if ($this->provider === 'facebook') {
            return 'https://www.facebook.com/plugins/video.php?show_text=false&autoplay=true&href='.rawurlencode($this->video_url);
        }

        return "https://www.youtube-nocookie.com/embed/{$this->video_id}?autoplay=1&rel=0";
    }

    protected static function booted(): void
    {
        static::saved(fn () => app(\App\Services\PageCache::class)->flush());
        static::deleted(function (Video $video) {
            app(ImageService::class)->delete($video->thumbnail_path);
            app(\App\Services\PageCache::class)->flush();
        });
    }
}
