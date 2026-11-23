<?php

namespace App\Services;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Deletes EXPIRED files from the file cache.
 *
 * Laravel's file cache only removes an expired entry when somebody reads that exact key.
 * Our page cache uses a new "version" after every publish, so the old-version keys are never
 * read again and would pile up forever (disk space + inode limits on cPanel). This sweeps them.
 *
 * Each cache file starts with a 10-digit expiry timestamp, so we only read 10 bytes per file.
 */
class CachePruner
{
    private const MAX_FILES = 5000;      // per run, keeps it cheap

    private const MIN_INTERVAL = 600;    // seconds between automatic sweeps

    public function path(): ?string
    {
        if (config('cache.default') !== 'file') {
            return null;
        }

        return config('cache.stores.file.path');
    }

    /** Sweep at most once per MIN_INTERVAL. Returns how many files were removed (0 when skipped). */
    public function pruneIfDue(): int
    {
        $path = $this->path();
        if (! $path || ! is_dir($path)) {
            return 0;
        }

        $marker = $path.'/.pruned';
        if (is_file($marker) && time() - (int) @filemtime($marker) < self::MIN_INTERVAL) {
            return 0;
        }
        @touch($marker);

        return $this->prune();
    }

    public function prune(): int
    {
        $path = $this->path();
        if (! $path || ! is_dir($path)) {
            return 0;
        }

        $removed = 0;
        $seen = 0;
        $now = time();

        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (! $file->isFile() || $file->getFilename()[0] === '.') {
                continue;
            }
            if (++$seen > self::MAX_FILES) {
                break;
            }
            $handle = @fopen($file->getPathname(), 'rb');
            if (! $handle) {
                continue;
            }
            $expiry = (int) fread($handle, 10);
            fclose($handle);

            if ($expiry > 0 && $expiry < $now && @unlink($file->getPathname())) {
                $removed++;
            }
        }

        return $removed;
    }
}
