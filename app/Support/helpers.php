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

if (! function_exists('social_links')) {
    /** Social icons in a fixed order: Facebook, Instagram, YouTube, X, LinkedIn (only the ones with a real link). */
    function social_links(): array
    {
        return array_filter([
            'fab-facebook-f' => ['Facebook', setting('social_facebook')],
            'fab-instagram' => ['Instagram', setting('social_instagram')],
            'fab-youtube' => ['YouTube', setting('social_youtube')],
            'fab-x-twitter' => ['X', setting('social_x')],
            'fab-linkedin-in' => ['LinkedIn', setting('social_linkedin')],
        ], fn ($s) => filled($s[1]) && str_starts_with($s[1], 'http'));
    }
}

if (! function_exists('bn_fulldate_both')) {
    function bn_fulldate_both(?DateTimeInterface $date): string
    {
        return \App\Support\Bangla::fullDateBoth($date);
    }
}

if (! function_exists('site_brand')) {
    /** "দুরন্ত টাইমস (DURONTO TIMES)" when a Bangla name is set, otherwise just the site name. Used for alt text, h1 and the title. */
    function site_brand(): string
    {
        $en = (string) setting('site_name');
        $bn = (string) setting('site_name_bn');

        return filled($bn) && $bn !== $en ? $bn.' ('.$en.')' : $en;
    }
}
