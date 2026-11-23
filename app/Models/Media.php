<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Number;

/** One image in the media library (a file under public/uploads). */
class Media extends Model
{
    use HasFactory;

    protected $table = 'media';

    protected $fillable = ['path', 'thumb_path', 'original_name', 'mime', 'size', 'width', 'height', 'alt', 'caption', 'optimized_q', 'user_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getUrlAttribute(): string
    {
        return asset('uploads/'.$this->path);
    }

    public function getThumbUrlAttribute(): string
    {
        return asset('uploads/'.($this->thumb_path ?: $this->path));
    }

    /** Shape used by the library page and the picker window. @return array<string, mixed> */
    public function toPicker(?User $viewer = null): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            'thumb' => $this->thumb_url,
            'name' => $this->original_name ?: basename($this->path),
            'alt' => (string) $this->alt,
            'caption' => (string) $this->caption,
            'w' => $this->width,
            'h' => $this->height,
            'bytes' => $this->size,
            'size' => Number::fileSize($this->size, 0),
            'date' => bn_date($this->created_at),
            'by' => $this->user?->name,
            'can' => $viewer ? ($viewer->isNewsDesk() || $this->user_id === $viewer->id) : false,
        ];
    }
}
