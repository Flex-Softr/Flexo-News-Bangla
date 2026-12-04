<?php

namespace App\Support;

/**
 * The right-hand (or left-hand) column: which widgets exist, in which order, which are on,
 * and on which kinds of page the column is shown at all.
 * Admin -> সাইডবার edits it; partials/sidebar.blade.php prints it.
 */
class Sidebar
{
    /** key => [label, hint]. Add a new widget = add a line here + resources/views/partials/widgets/<key>.blade.php */
    public const WIDGETS = [
        'ad' => ['বিজ্ঞাপন ১', 'বিজ্ঞাপন → "সাইডবার" জায়গা'],
        'archive' => ['আর্কাইভ খোঁজা', 'তারিখ, এলাকা, বিভাগ ও শিরোনাম দিয়ে পুরোনো সংবাদ'],
        'latest_tabs' => ['সর্বশেষ / জনপ্রিয় (ট্যাব)', 'দুই ট্যাবে সর্বশেষ ও জনপ্রিয় সংবাদ'],
        'most_read' => ['সর্বাধিক পঠিত', 'গত ৭ দিনের সবচেয়ে বেশি পড়া সংবাদ'],
        'categories' => ['বিভাগের তালিকা', 'সব মেনু-বিভাগের লিংক'],
        'ad2' => ['বিজ্ঞাপন ২', 'বিজ্ঞাপন → "সাইডবার ২" জায়গা'],
    ];

    /** page kind => label */
    public const PAGES = [
        'home' => 'হোম পেজ',
        'category' => 'বিভাগ / এলাকা / ট্যাগের পেজ',
        'article' => 'সংবাদের পেজ',
        'other' => 'অন্যান্য (সার্চ, আর্কাইভ, ভিডিও, স্ট্যাটিক পেজ, ফর্ম)',
    ];

    /** @return list<array{key: string, on: bool}> saved order first, any widget not yet saved appended */
    public static function widgets(): array
    {
        $saved = json_decode((string) setting('sidebar_widgets'), true);
        $out = [];
        if (is_array($saved)) {
            foreach ($saved as $row) {
                if (is_array($row) && isset($row['key']) && isset(self::WIDGETS[$row['key']]) && ! isset($out[$row['key']])) {
                    $out[$row['key']] = ['key' => $row['key'], 'on' => (bool) ($row['on'] ?? false)];
                }
            }
        }
        // defaults for anything missing: what the sites showed before this page existed
        $default = ['ad' => true, 'archive' => (bool) setting('sidebar_archive'), 'latest_tabs' => false, 'most_read' => true, 'categories' => false, 'ad2' => false];
        foreach (self::WIDGETS as $key => $_) {
            $out[$key] ??= ['key' => $key, 'on' => $default[$key] ?? false];
        }

        return array_values($out);
    }

    public static function on(string $page): bool
    {
        return (bool) setting('sidebar_on_'.$page, true);
    }

    public static function layoutClass(string $page): string
    {
        if (! self::on($page)) {
            return 'layout layout--full';
        }

        return setting('sidebar_position') === 'left' ? 'layout layout--left' : 'layout';
    }
}
