<?php

namespace App\Console\Commands;

use App\Services\PageCache;
use Illuminate\Console\Command;

/**
 * `php artisan portal:flush`
 *
 * Drops every cached public page. Run after changing a Blade template or CSS
 * (articles/categories flush automatically when edited in the admin).
 */
class FlushPageCache extends Command
{
    protected $signature = 'portal:flush';

    protected $description = 'Invalidate all cached public pages and homepage data';

    public function handle(PageCache $cache): int
    {
        $cache->flush();
        $this->components->info('Public page cache invalidated.');

        return self::SUCCESS;
    }
}
