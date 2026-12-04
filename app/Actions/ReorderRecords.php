<?php

namespace App\Actions;

use App\Models\Ad;
use App\Models\Category;
use App\Models\Video;
use App\Services\PageCache;
use InvalidArgumentException;

/**
 * Saves a drag-and-drop order. The browser sends the ids in their new order;
 * we write 1,2,3... into the position column.
 *
 * Only the whitelisted models/columns below can be reordered - the "type" in the
 * URL is never used to build a class name.
 */
class ReorderRecords
{
    /** @var array<string, array{0: class-string, 1: string}> */
    private const TARGETS = [
        'categories' => [Category::class, 'position'],
        'locations' => [\App\Models\Location::class, 'position'],
        'home-blocks' => [Category::class, 'home_position'],
        'videos' => [Video::class, 'position'],
        'ads' => [Ad::class, 'position'],
        'pages' => [\App\Models\Page::class, 'position'],
        'reporters' => [\App\Models\Reporter::class, 'position'],
    ];

    public function __construct(private readonly PageCache $cache) {}

    public static function types(): array
    {
        return array_keys(self::TARGETS);
    }

    /** @param  list<int>  $ids */
    public function __invoke(string $type, array $ids): void
    {
        [$model, $column] = self::TARGETS[$type] ?? throw new InvalidArgumentException("Unknown type $type");

        foreach (array_values($ids) as $i => $id) {
            // toBase(): raw UPDATE, skips model events so we flush the cache ONCE below.
            $model::query()->whereKey((int) $id)->toBase()->update([$column => $i + 1]);
        }

        $this->cache->flush();
    }
}
