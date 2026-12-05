<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** A "from date - to date" filter read from the query string (Y-m-d). Either side may be empty; a reversed range is swapped. */
final class DateRange
{
    /** @return array{0: ?Carbon, 1: ?Carbon} start of the first day, end of the last day */
    public static function read(Request $request, string $fromKey = 'from', string $toKey = 'to'): array
    {
        $from = self::parse($request->query($fromKey));
        $to = self::parse($request->query($toKey));
        if ($from && $to && $from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from?->startOfDay(), $to?->endOfDay()];
    }

    private static function parse(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        try {
            return Carbon::createFromFormat('Y-m-d', $value, config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }
    }
}
