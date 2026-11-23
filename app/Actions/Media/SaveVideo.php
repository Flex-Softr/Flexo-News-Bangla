<?php

namespace App\Actions\Media;

use App\Models\Video;
use App\Services\ImageService;
use App\Support\VideoUrl;
use Illuminate\Http\UploadedFile;

class SaveVideo
{
    public function __construct(private readonly ImageService $images) {}

    /** @param array<string, mixed> $data validated VideoRequest data */
    public function __invoke(array $data, ?UploadedFile $thumbnail, ?Video $video = null): Video
    {
        $parsed = VideoUrl::parse($data['video_url']);

        $video ??= new Video(['position' => 0]);
        $video->fill([
            'title' => $data['title'],
            'provider' => $parsed['provider'],
            'video_url' => $parsed['url'],
            'video_id' => $parsed['id'],
            'description' => $data['description'] ?? null,
            'is_published' => (bool) ($data['is_published'] ?? false),
            'show_on_home' => (bool) ($data['show_on_home'] ?? false),
            'published_at' => $data['published_at'] ?? $video->published_at ?? now(),
        ]);

        if ($thumbnail) {
            $this->images->delete($video->thumbnail_path);
            $video->thumbnail_path = $this->images->storeImage($thumbnail, 'videos', 720);
        } elseif (! empty($data['thumbnail_media'])) {
            $video->thumbnail_path = app(\App\Services\MediaService::class)->pathFor($data['thumbnail_media']) ?? $video->thumbnail_path;
        }

        $video->save();

        return $video;
    }
}
