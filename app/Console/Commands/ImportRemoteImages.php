<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Services\PageCache;
use App\Services\RemoteImageImporter;
use Illuminate\Console\Command;

class ImportRemoteImages extends Command
{
    protected $signature = 'portal:import-images {--dry-run : only count, change nothing}';

    protected $description = 'Copy images that old articles load from other websites into the media library';

    public function handle(RemoteImageImporter $importer): int
    {
        $changed = 0;
        Article::query()->where('body', 'like', '%<img%')->orderBy('id')->each(function (Article $a) use ($importer, &$changed) {
            if (! preg_match('/<img\b[^>]*\bsrc\s*=\s*["\']https?:\/\//i', $a->body)) {
                return;
            }
            $new = $importer->localize($a->body);
            if ($new !== $a->body) {
                $changed++;
                $this->line("#{$a->id} {$a->title}");
                if (! $this->option('dry-run')) {
                    $a->body = $new;
                    $a->saveQuietly();
                }
            }
        });

        if ($changed && ! $this->option('dry-run')) {
            PageCache::flush();
        }
        $this->info("{$changed} টি লেখার ছবি লাইব্রেরিতে আনা হয়েছে।");

        return self::SUCCESS;
    }
}
