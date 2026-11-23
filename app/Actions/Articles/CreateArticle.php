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

class CreateArticle
{
    public function __construct(
        private readonly BuildArticleAttributes $buildAttributes,
        private readonly SyncArticleTags $syncTags,
        private readonly SyncArticleTerms $syncTerms,
        private readonly ImageService $images,
        private readonly MediaService $media,
    ) {}

    /** @param  array<string, mixed>  $input  validated form data */
    public function __invoke(User $author, array $input, ?UploadedFile $image = null): Article
    {
        $imagePath = $image ? $this->storeImage($image) : $this->media->pathFor($input['image_media'] ?? null, needThumb: true);

        try {
            return DB::transaction(function () use ($author, $input, $imagePath) {
                $article = new Article(($this->buildAttributes)($author, $input));
                $article->user_id = $author->id;
                $article->image_path = $imagePath;
                $article->save();

                ($this->syncTags)($article, $input['tags'] ?? null);
                ($this->syncTerms)($article, 'categories', $input['extra_categories'] ?? null, (int) $article->category_id);
                ($this->syncTerms)($article, 'locations', $input['location_ids'] ?? null);

                return $article;
            });
        } catch (\Throwable $e) {
            // Do not leave an orphan file behind when the DB write fails.
            $this->images->delete($imagePath);
            throw $e;
        }
    }

    private function storeImage(?UploadedFile $image): ?string
    {
        if (! $image) {
            return null;
        }

        try {
            return $this->images->storeArticleImage($image);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['image' => $e->getMessage()]);
        }
    }
}
