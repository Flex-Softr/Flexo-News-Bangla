<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Throwable;

/** Recognises "table/column does not exist": what a visitor sees when new code runs before its database update. */
final class SchemaError
{
    public static function matches(Throwable $e): bool
    {
        for ($i = 0; $e && $i < 6; $i++, $e = $e->getPrevious()) {
            if (! $e instanceof QueryException) {
                continue;
            }
            $m = $e->getMessage();

            return in_array((string) $e->getCode(), ['42S02', '42S22'], true)
                || str_contains($m, 'no such table') || str_contains($m, 'no such column')
                || str_contains($m, 'Base table or view not found') || str_contains($m, 'Unknown column');
        }

        return false;
    }
}
