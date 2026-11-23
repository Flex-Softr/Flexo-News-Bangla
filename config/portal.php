<?php

/*
|--------------------------------------------------------------------------
| Portal settings
|--------------------------------------------------------------------------
| Everything that is "site specific" lives here so views and services never
| hard-code names, numbers or cache times. Change values through .env.
*/

return [
    // Shown in Admin -> সিস্টেম. scripts/build-release.sh writes the real number into the VERSION file.
    'version' => is_file(base_path('VERSION')) ? trim((string) file_get_contents(base_path('VERSION'))) : 'dev',

    // Installer internals (tests override these; leave null in production).
    'installed_override' => null,
    'install_lock' => null,
    'install_sqlite' => null,

    'name' => env('APP_NAME', 'বাংলা নিউজ'),
    'tagline' => env('PORTAL_TAGLINE', 'বাংলাদেশের সর্বশেষ সংবাদ'),
    'description' => env('PORTAL_DESCRIPTION', 'দেশ ও বিদেশের সর্বশেষ খবর'),

    // Trust Cloudflare / reverse-proxy headers so https & client IP are detected.
    'behind_cloudflare' => (bool) env('PORTAL_BEHIND_CLOUDFLARE', false),

    'cache' => [
        // Seconds a full public HTML page is kept in the file cache.
        'page_ttl' => (int) env('PORTAL_PAGE_CACHE_TTL', 300),
        // Seconds the browser / Cloudflare may keep a page (s-maxage).
        'edge_ttl' => 300,
        // Seconds for menu / sidebar data.
        'data_ttl' => 600,
    ],

    'pagination' => [
        'category' => 15,
        'search' => 15,
        'admin' => 20,
        // Admin tables: the choices in the "per page" box, and the limits for a typed-in number.
        'options' => [20, 50, 100],
        'min' => 5,
        'max' => 200,
    ],

    'home' => [
        'latest' => 12,
        'featured' => 5,
        'breaking' => 6,
        'most_read' => 6,
        'per_category_block' => 4,
    ],

    'images' => [
        // Larger edge in pixels for the main image and the thumbnail.
        'main_width' => 1600,
        'thumb_width' => 480,
        'quality' => 82,
        'max_upload_kb' => 8192,
    ],

    // Read through config (not env()) so it still works after `php artisan config:cache`.
    'admin' => [
        'name' => env('ADMIN_NAME', 'Site Admin'),
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        'username' => env('ADMIN_USERNAME', 'admin'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    'seo' => [
        'default_image' => '/images/default-share.jpg',
        'twitter' => null,
    ],
];
