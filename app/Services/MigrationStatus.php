<?php

namespace App\Services;

use Throwable;

/** How many database updates (migrations) of the uploaded code have not been run yet. */
class MigrationStatus
{
    public static function pending(): int
    {
        try {
            $migrator = app('migrator');
            $files = array_keys($migrator->getMigrationFiles([database_path('migrations')]));

            return count(array_diff($files, $migrator->getRepository()->getRan()));
        } catch (Throwable) {
            return 0;
        }
    }
}
