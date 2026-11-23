<?php

namespace App\Actions\Articles;

use App\Models\Article;
use Illuminate\Support\Facades\DB;

/**
 * Adds one to today's counter for an article: a page view, a photo-card download or a share.
 * Called by the tiny beacons in public/js (public pages are cached, so PHP only runs for these).
 */
class RecordArticleEvent
{
    private const COLUMNS = ['view' => 'views', 'card' => 'card_downloads', 'share' => 'shares'];

    public function __invoke(int $articleId, string $type = 'view'): void
    {
        $column = self::COLUMNS[$type] ?? null;
        if (! $column || ! Article::query()->published()->whereKey($articleId)->exists()) {
            return;
        }

        if ($type === 'view') {
            Article::query()->whereKey($articleId)->toBase()->increment('views_count');
        }

        // One atomic statement (INSERT ... ON CONFLICT/DUPLICATE KEY UPDATE): safe under concurrent visitors.
        DB::table('article_stats')->upsert(
            [['article_id' => $articleId, 'day' => now()->toDateString(), $column => 1]],
            ['article_id', 'day'],
            [$column => DB::raw("$column + 1")],
        );
    }
}
