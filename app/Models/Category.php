<?php

namespace App\Models;

use App\Enums\HomeLayout;
use App\Observers\CategoryObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['parent_id', 'name', 'slug', 'description', 'position', 'show_in_menu', 'show_on_home', 'home_position', 'home_layout', 'home_limit', 'color'])]
#[ObservedBy([CategoryObserver::class])]
class Category extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'show_in_menu' => 'boolean',
            'show_on_home' => 'boolean',
            'home_layout' => HomeLayout::class,
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('id');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    public function getUrlAttribute(): string
    {
        return route('category.show', ['category' => $this->slug]);
    }
}
