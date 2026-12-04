<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** প্রতিনিধি — shown in the story byline instead of the logged-in staff member. */
class Reporter extends Model
{
    protected $fillable = ['name', 'designation', 'photo_path', 'is_active', 'position'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('position')->orderBy('name');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    /** Same name as User::avatar_url so the byline can treat both alike. */
    public function getAvatarUrlAttribute(): ?string
    {
        return upload_url($this->photo_path);
    }
}
