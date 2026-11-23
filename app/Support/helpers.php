<?php

use App\Support\Bangla;

/*
 * Global view helpers (autoloaded through composer.json "autoload.files").
 * Keep this file tiny: real logic lives in App\Support\Bangla.
 */

if (! function_exists('bn_digits')) {
    /** Convert 0-9 to ০-৯ */
    function bn_digits(string|int|float|null $value): string
    {
        return Bangla::digits((string) $value);
    }
}

if (! function_exists('bn_date')) {
    /** e.g. "২৩ নভেম্বর ২০২৬" */
    function bn_date(?DateTimeInterface $date): string
    {
        return Bangla::date($date);
    }
}

if (! function_exists('bn_datetime')) {
    /** e.g. "২৩ নভেম্বর ২০২৬, ০৪:৩৭ অপরাহ্ণ" */
    function bn_datetime(?DateTimeInterface $date): string
    {
        return Bangla::dateTime($date);
    }
}

if (! function_exists('bn_ago')) {
    /** e.g. "৫ মিনিট আগে" */
    function bn_ago(?DateTimeInterface $date): string
    {
        return Bangla::ago($date);
    }
}
