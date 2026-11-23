<?php

namespace App\Console\Commands;

use App\Services\CachePruner;
use App\Services\SiteOptimizer;
use Illuminate\Console\Command;

/** `php artisan portal:optimize` - speed-ups for production (config/route/view cache + old cache cleanup). */
class PortalOptimize extends Command
{
    protected $signature = 'portal:optimize';

    protected $description = 'Enable config/route/view caches and remove expired cache files';

    public function handle(SiteOptimizer $optimizer, CachePruner $pruner): int
    {
        $result = $optimizer->run();
        $result['ok'] ? $this->components->info($result['message']) : $this->components->error($result['message']);

        $this->components->info('Expired cache files removed: '.$pruner->prune());

        return $result['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
