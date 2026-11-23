<?php

namespace App\Actions\Articles;

use App\Models\Article;
use App\Models\User;
use App\Services\ImageService;
use App\Services\MediaService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class UpdateArticle
{
    public function __construct(
        private readonly BuildArticleAttributes $buildAttributes,
        private readonly SyncArticleTags $syncTags,
        private readonly SyncArticleTerms $syncTerms,
        private readonly ImageService $images,
        private readonly MediaService $media,
    ) {}

    /** @param  array<string, mixed>  $input  validated form data */
    public function __invoke(User $actor, Article $article, array $input, ?UploadedFile $image = null): Article
    {
        $oldImage = $article->image_path;
        $newImage = null;

        if ($image) {
            try {
                $newImage = $this->images->storeArticleImage($image);
            } catch (RuntimeException $e) {
                throw ValidationException::withMessages(['image' => $e->getMessage()]);
            }
        } else {
            // a photo picked from the media library instead of a new upload
            $newImage = $this->media->pathFor($input['image_media'] ?? null, needThumb: true);
        }

        try {
            DB::transaction(function () use ($actor, $article, $input, $newImage) {
                $attributes = ($this->buildAttributes)($actor, $input);

                // Keep the original publish time when an already-published
                // article is edited and no new date was typed.
                if ($article->published_at && empty($input['published_at']) && $attributes['status'] === 'published') {
                    $attributes['published_at'] = $article->published_at;
                }

                $article->fill($attributes);
                if ($newImage) {
                    $article->image_path = $newImage;
                } elseif (! empty($input['remove_image'])) {
                    $article->image_path = null;
                }
                $article->save();

                ($this->syncTags)($article, $input['tags'] ?? null);
                ($this->syncTerms)($article, 'categories', $input['extra_categories'] ?? null, (int) $article->category_id);
                ($this->syncTerms)($article, 'locations', $input['location_ids'] ?? null);
            });
        } catch (\Throwable $e) {
            $this->images->delete($newImage);
            throw $e;
        }

        // Only after a successful save is it safe to remove the replaced file.
        if ($oldImage && $oldImage !== $article->image_path) {
            $this->images->delete($oldImage);
        }

        return $article->refresh();
    }
}
