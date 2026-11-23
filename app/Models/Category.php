<?php

namespace App\Models;

use App\Observers\CategoryObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description', 'position', 'show_in_menu', 'show_on_home'])]
#[ObservedBy([CategoryObserver::class])]
class Category extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'show_in_menu' => 'boolean',
            'show_on_home' => 'boolean',
        ];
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
