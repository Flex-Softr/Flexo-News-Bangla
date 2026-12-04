<?php

namespace App\Actions\Articles;

use App\Enums\ArticleStatus;
use App\Models\User;
use App\Services\RemoteImageImporter;
use App\Support\HtmlSanitizer;
use App\Support\Slug;
use Illuminate\Support\Carbon;

/**
 * Turns validated form input into safe database attributes and applies the
 * business rules that must hold no matter which screen sent the data:
 *
 *  1. Reporters can never publish - their "published" request becomes "pending".
 *  2. Only admin/editor can mark an article featured / breaking.
 *  3. The body is sanitised (XSS protection).
 *  4. A published article without a date is published "now".
 */
class BuildArticleAttributes
{
    /**
     * @param  array<string, mixed>  $input  validated data
     * @return array<string, mixed>
     */
    public function __invoke(User $actor, array $input): array
    {
        $status = ArticleStatus::from($input['status'] ?? ArticleStatus::Draft->value);
        if ($status === ArticleStatus::Published && ! $actor->isNewsDesk()) {
            $status = ArticleStatus::Pending;
        }

        $publishedAt = null;
        if ($status === ArticleStatus::Published) {
            $publishedAt = ! empty($input['published_at'])
                ? Carbon::parse($input['published_at'], config('app.timezone'))
                : now();
        }

        // pictures hot-linked from other sites are copied into our media library first
        $body = HtmlSanitizer::clean(app(RemoteImageImporter::class)->localize((string) ($input['body'] ?? '')));

        return [
            'category_id' => (int) $input['category_id'],
            'reporter_id' => filled($input['reporter_id'] ?? null) ? (int) $input['reporter_id'] : null,
            'title' => trim($input['title']),
            'slug' => Slug::make($input['title']),
            'excerpt' => filled($input['excerpt'] ?? null) ? trim($input['excerpt']) : null,
            'body' => $body,
            'image_caption' => filled($input['image_caption'] ?? null) ? trim($input['image_caption']) : null,
            'status' => $status->value,
            'published_at' => $publishedAt,
            'is_featured' => $actor->isNewsDesk() && ! empty($input['is_featured']),
            'is_breaking' => $actor->isNewsDesk() && ! empty($input['is_breaking']),
        ];
    }
}
