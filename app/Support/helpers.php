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

if (! function_exists('setting')) {
    /** Site setting edited in the admin panel (see config/settings.php). */
    function setting(string $key, mixed $default = null): mixed
    {
        return app(\App\Services\SettingsService::class)->get($key, $default);
    }
}

if (! function_exists('upload_url')) {
    /** Public URL of a file stored in public/uploads. */
    function upload_url(?string $path): ?string
    {
        return $path ? asset('uploads/'.ltrim($path, '/')) : null;
    }
}

if (! function_exists('per_page')) {
    /** Page size for a listing: admin setting first, config/portal.php as fallback. */
    function per_page(string $listing): int
    {
        return (int) setting("per_page_$listing", config("portal.pagination.$listing", 15));
    }
}

if (! function_exists('bn_fulldate')) {
    /** e.g. "সোমবার, ২৩ নভেম্বর ২০২৬" */
    function bn_fulldate(?DateTimeInterface $date): string
    {
        return Bangla::fullDate($date);
    }
}
