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
            'card_for' => 'datetime',
            'push_sent_at' => 'datetime',
            'is_featured' => 'boolean',
            'is_breaking' => 'boolean',
        ];
    }

    /* ------------------------------------------------------------ relations */

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Extra categories (the main one is `category`). */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'article_category');
    }

    public function locations(): BelongsToMany
    {
        return $this->belongsToMany(Location::class, 'article_location');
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

    /** In any of these categories: as the main one or as an extra one. */
    public function scopeInCategories(Builder $query, array $ids): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->whereIn('category_id', $ids)
            ->orWhereIn('id', fn ($sub) => $sub->select('article_id')->from('article_category')->whereIn('category_id', $ids)));
    }

    /** In any of these places (pass Location::treeIds() to include everything below). */
    public function scopeInLocations(Builder $query, array $ids): Builder
    {
        return $query->whereIn('id', fn ($sub) => $sub->select('article_id')->from('article_location')->whereIn('location_id', $ids));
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

    /** Share card (1200x630 JPG) made in the browser; null until someone from the newsroom opened the admin. */
    public function getCardUrlAttribute(): ?string
    {
        return $this->card_path && ! $this->cardIsStale()
            ? upload_url($this->card_path).'?v='.$this->card_for->timestamp
            : null;
    }

    public function cardIsStale(): bool
    {
        return ! $this->card_path || $this->card_for?->timestamp !== $this->updated_at?->timestamp;
    }

    /**
     * Everything public/js/photocard.js needs to draw the card. Plain strings only:
     * the browser (not PHP) does the drawing so Bangla text is shaped correctly.
     *
     * @return array<string, mixed>
     */
    public function cardData(bool $forStaff = false): array
    {
        return [
            'title' => $this->title,
            'category' => $this->loadMissing('category')->category?->name,
            'date' => bn_date($this->published_at),
            'dateFull' => bn_fulldate($this->published_at),   // "সোমবার, ৩০ নভেম্বর ২০২৬" (crimson card)
            'socials' => self::cardSocials(),
            'image' => $this->image_path ? $this->image_url : null,
            'site' => setting('site_name'),
            'host' => parse_url(url('/'), PHP_URL_HOST),
            'logo' => upload_url(setting('logo')),
            'color' => setting('color_primary'),
            'template' => setting('card_template'),
            'size' => setting('card_size'),
            'cta' => setting('card_cta'),
            'fontHead' => app(\App\Services\FontService::class)->family(setting('card_font')),
            'fontBody' => app(\App\Services\FontService::class)->family(setting('font_secondary')),
            'file' => 'news-card-'.$this->id.'.jpg',
            'upload' => $forStaff && $this->is_visible && $this->cardIsStale() ? route('admin.articles.card', $this) : null,
        ];
    }

    /**
     * Which social networks have a link set (Admin -> সেটিংস -> যোগাযোগ), in a fixed order.
     * The crimson card draws one small icon for each, next to the site name.
     *
     * @return list<string>
     */
    public static function cardSocials(): array
    {
        return array_keys(array_filter([
            'facebook' => setting('social_facebook'),
            'youtube' => setting('social_youtube'),
            'x' => setting('social_x'),
            'linkedin' => setting('social_linkedin'),
        ]));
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
