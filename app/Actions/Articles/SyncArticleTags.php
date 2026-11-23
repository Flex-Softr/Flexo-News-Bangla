<?php

namespace App\Actions\Articles;

use App\Models\Article;
use App\Models\Tag;
use App\Support\Slug;

/**
 * "বাংলাদেশ, ক্রিকেট ,  বাজেট" -> attaches 3 tags, creating missing ones.
 */
class SyncArticleTags
{
    public function __invoke(Article $article, ?string $csv): void
    {
        $names = collect(preg_split('/[,،，]+/u', (string) $csv) ?: [])
            ->map(fn ($n) => trim($n))
            ->filter()
            ->map(fn ($n) => mb_substr($n, 0, 60))
            ->unique(fn ($n) => mb_strtolower($n))
            ->take(10);

        $ids = $names->map(function (string $name) {
            $slug = Slug::make($name, 100);

            return Tag::firstOrCreate(['slug' => $slug], ['name' => $name])->id;
        })->all();

        $article->tags()->sync($ids);
    }
}
