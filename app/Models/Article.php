<?php

namespace App\Models;

use App\Enums\ArticleStatus;
use App\Observers\ArticleObserver;
use App\Services\ImageService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'category_id', 'user_id', 'title', 'slug', 'excerpt', 'body',
    'image_path', 'image_caption', 'status', 'published_at',
    'is_featured', 'is_breaking',
])]
#[ObservedBy([ArticleObserver::class])]
class Article extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => ArticleStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'is_breaking' => 'boolean',
        ];
    }

    /* ------------------------------------------------------------ relations */

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /* --------------------------------------------------------------- scopes */

    /** Visible to the public: status=published AND publish time has arrived. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ArticleStatus::Published->value)
            ->where('published_at', '<=', now());
    }

    public function scopeLatestPublished(Builder $query): Builder
    {
        return $query->published()->orderByDesc('published_at')->orderByDesc('id');
    }

    /** Select only what list pages need (never load the heavy `body` column). */
    public function scopeForListing(Builder $query): Builder
    {
        return $query->select([
            'id', 'category_id', 'user_id', 'title', 'slug', 'excerpt',
            'image_path', 'image_caption', 'status', 'published_at', 'views_count',
        ])->with('category:id,name,slug');
    }

    /* ----------------------------------------------------------- accessors */

    public function getUrlAttribute(): string
    {
        return route('article.show', ['article' => $this->id, 'slug' => $this->slug]);
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? asset('uploads/'.$this->image_path) : null;
    }

    public function getThumbUrlAttribute(): ?string
    {
        return $this->image_path ? asset('uploads/'.ImageService::thumbPath($this->image_path)) : null;
    }

    public function getIsVisibleAttribute(): bool
    {
        return $this->status === ArticleStatus::Published
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    /** Plain-text summary: manual excerpt, else the first 160 chars of the body. */
    public function getSummaryAttribute(): string
    {
        return $this->excerpt ?: Str::limit(trim(strip_tags((string) $this->body)), 160);
    }
}
