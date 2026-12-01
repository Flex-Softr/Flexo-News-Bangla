<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['type', 'name', 'email', 'phone', 'subject', 'location', 'message', 'photos', 'ip', 'read_at'])]
class Submission extends Model
{
    protected function casts(): array
    {
        return ['photos' => 'array', 'read_at' => 'datetime'];
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'news' ? 'খবর' : 'যোগাযোগ';
    }

    /** Unread count for the admin menu badge. Never breaks a page (e.g. before the DB update is run). */
    public static function unreadCount(): int
    {
        try {
            return static::query()->unread()->count();
        } catch (\Throwable) {
            return 0;
        }
    }
}
