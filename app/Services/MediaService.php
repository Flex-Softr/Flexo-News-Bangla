<?php

namespace App\Services;

use App\Models\Ad;
use App\Models\Article;
use App\Models\Media;
use App\Models\Video;
use Illuminate\Support\Facades\Storage;

/**
 * The media library: bookkeeping for every image under public/uploads.
 *
 * Files are produced by ImageService; this class records them, finds where they are used,
 * deletes them, syncs old files into the library and runs the image optimizer.
 */
class MediaService
{
    private const DISK = 'uploads';

    /** Folders scanned by sync(): not the generated photo cards. */
    private const SYNC_DIRS = ['articles', 'ads', 'videos', 'branding'];

    /** @var array<string, true>|null path => true, memoised per request */
    private ?array $usedMemo = null;

    public function __construct(private readonly ImageService $images) {}

    public function record(string $path, ?string $thumb, string $name, ?int $userId = null, ?int $quality = null): Media
    {
        $abs = Storage::disk(self::DISK)->path($path);
        $info = @getimagesize($abs) ?: [null, null, 'mime' => null];

        return Media::query()->firstOrCreate(['path' => $path], [
            'thumb_path' => $thumb,
            'original_name' => mb_substr($name, 0, 200),
            'mime' => $info['mime'] ?? null,
            'size' => is_file($abs) ? (int) filesize($abs) : 0,
            'width' => $info[0] ?? null,
            'height' => $info[1] ?? null,
            'optimized_q' => $quality,
            'user_id' => $userId,
        ]);
    }

    /** Make sure a small version exists, so the image can be used as a news photo. */
    public function ensureThumb(Media $media): Media
    {
        $disk = Storage::disk(self::DISK);
        if ($media->thumb_path && $disk->exists($media->thumb_path)) {
            return $media;
        }
        $thumb = $this->images->makeThumb($media->path);
        if ($thumb) {
            $media->update(['thumb_path' => $thumb]);
        }

        return $media;
    }

    /** The stored path of a library image chosen in a form (news photos also need their small version). */
    public function pathFor(int|string|null $id, bool $needThumb = false): ?string
    {
        $media = $id ? Media::query()->find((int) $id) : null;
        if (! $media) {
            return null;
        }

        return ($needThumb ? $this->ensureThumb($media) : $media)->path;
    }

    /** Remove the files and the library row. */
    public function delete(Media $media): void
    {
        Storage::disk(self::DISK)->delete(array_filter([$media->path, $media->thumb_path]));
        $media->delete();
    }

    /**
     * Bring files that were uploaded before the library existed into it.
     *
     * @return int how many were added
     */
    public function sync(int $limit = 3000): int
    {
        $disk = Storage::disk(self::DISK);
        $known = Media::query()->pluck('path')->flip();
        $added = 0;

        foreach (self::SYNC_DIRS as $dir) {
            foreach ($disk->allFiles($dir) as $file) {
                if (! preg_match('/\.(webp|jpe?g|png)$/i', $file) || str_contains($file, '-thumb.') || $known->has($file)) {
                    continue;
                }
                if ($added >= $limit) {
                    return $added;
                }
                $thumb = ImageService::thumbPath($file);
                $this->record($file, ($thumb !== $file && $disk->exists($thumb)) ? $thumb : null, basename($file));
                $added++;
            }
        }

        return $added;
    }

    /** @return list<array{type: string, title: string, url: string|null}> where this image is used */
    public function usage(Media $media): array
    {
        $uses = [];
        $paths = array_filter([$media->path, $media->thumb_path]);

        Article::query()->whereIn('image_path', $paths)->get(['id', 'title'])->each(function ($a) use (&$uses) {
            $uses[] = ['type' => 'সংবাদের প্রধান ছবি', 'title' => $a->title, 'url' => route('admin.articles.edit', $a)];
        });
        Article::query()->where('body', 'like', '%uploads/'.$media->path.'%')->get(['id', 'title'])->each(function ($a) use (&$uses) {
            $uses[] = ['type' => 'সংবাদের লেখার ভেতরে', 'title' => $a->title, 'url' => route('admin.articles.edit', $a)];
        });
        Video::query()->where('thumbnail_path', $media->path)->get(['id', 'title'])->each(function ($v) use (&$uses) {
            $uses[] = ['type' => 'ভিডিওর থাম্বনেইল', 'title' => $v->title, 'url' => route('admin.videos.edit', $v)];
        });
        Ad::query()->where('image_path', $media->path)->get(['id', 'title'])->each(function ($a) use (&$uses) {
            $uses[] = ['type' => 'বিজ্ঞাপন', 'title' => $a->title, 'url' => route('admin.ads.edit', $a)];
        });
        foreach ($this->settingImages() as $key => $path) {
            if ($path === $media->path) {
                $uses[] = ['type' => 'সাইট সেটিংস', 'title' => config("settings.fields.$key.label", $key), 'url' => route('admin.settings.edit')];
            }
        }

        return $uses;
    }

    /** @return array<string, true> every image path that is referenced somewhere (for the "unused" filter) */
    public function usedPaths(): array
    {
        if ($this->usedMemo !== null) {
            return $this->usedMemo;
        }

        $used = [];
        $add = function (?string $p) use (&$used) {
            if ($p) {
                $used[preg_replace('/-thumb\.(webp|jpg)$/', '.$1', $p)] = true;
            }
        };

        Article::query()->whereNotNull('image_path')->pluck('image_path')->each($add);
        Video::query()->whereNotNull('thumbnail_path')->pluck('thumbnail_path')->each($add);
        Ad::query()->whereNotNull('image_path')->pluck('image_path')->each($add);
        foreach ($this->settingImages() as $path) {
            $add($path);
        }

        // images placed inside article text
        Article::query()->select(['id', 'body'])->where('body', 'like', '%uploads/%')->chunkById(200, function ($articles) use ($add) {
            foreach ($articles as $article) {
                if (preg_match_all('#uploads/([A-Za-z0-9_\-./]+\.(?:webp|jpe?g|png))#', (string) $article->body, $m)) {
                    array_map($add, $m[1]);
                }
            }
        });

        return $this->usedMemo = $used;
    }

    /**
     * The image optimizer: re-compress one library image with the current size/quality settings.
     *
     * @return int bytes saved
     */
    public function optimize(Media $media, int $maxWidth, int $quality): int
    {
        $saved = $this->images->reencode($media->path, $maxWidth, $quality);

        $abs = Storage::disk(self::DISK)->path($media->path);
        $info = @getimagesize($abs);
        $media->update([
            'size' => is_file($abs) ? (int) filesize($abs) : $media->size,
            'width' => $info[0] ?? $media->width,
            'height' => $info[1] ?? $media->height,
            'optimized_q' => $quality,
        ]);

        return $saved;
    }

    /** @return list<int> ids of images that would benefit from optimizing with the current settings */
    public function optimizableIds(int $maxWidth, int $quality): array
    {
        return Media::query()
            ->where(function ($q) use ($maxWidth, $quality) {
                $q->whereNull('optimized_q')->orWhere('optimized_q', '>', $quality)->orWhere('width', '>', $maxWidth);
            })
            ->where(function ($q) {
                $q->where('path', 'like', '%.webp')->orWhere('path', 'like', '%.jpg')->orWhere('path', 'like', '%.jpeg');
            })
            ->orderBy('id')->pluck('id')->all();
    }

    /** @return array<string, string> setting key => image path, for image-type settings */
    private function settingImages(): array
    {
        $stored = app(SettingsService::class)->all();
        $out = [];
        foreach (config('settings.fields') as $key => $field) {
            if (($field['type'] ?? null) === 'image' && ! empty($stored[$key])) {
                $out[$key] = $stored[$key];
            }
        }

        return $out;
    }
}
