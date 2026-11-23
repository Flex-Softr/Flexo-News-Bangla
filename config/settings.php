<?php

/*
|--------------------------------------------------------------------------
| Site settings registry  (everything editable from  Admin -> সাইট সেটিংস)
|--------------------------------------------------------------------------
| ONE place describes every setting: group, label, input type and default.
| The admin form and the validation are generated from this file, so adding a
| new setting is a 4-line change here - no migration, controller or view edit.
|
| types: text | textarea | color | number | select | toggle | image
| Read a value anywhere with:  setting('site_name')
*/

return [
    'groups' => [
        'general' => 'সাধারণ',
        'branding' => 'লোগো ও রং',
        'layout' => 'হোম পেজ ও পেজিনেশন',
        'contact' => 'যোগাযোগ ও সোশ্যাল',
        'footer' => 'ফুটার',
        'seo' => 'SEO ও অ্যানালিটিক্স',
    ],

    'fields' => [
        // ---- general
        'site_name' => ['group' => 'general', 'type' => 'text', 'label' => 'সাইটের নাম', 'default' => 'বাংলা নিউজ', 'max' => 80],
        'site_tagline' => ['group' => 'general', 'type' => 'text', 'label' => 'ট্যাগলাইন', 'default' => 'সাফল্যের গল্প, সবার আগে', 'max' => 120],
        'site_description' => ['group' => 'general', 'type' => 'textarea', 'label' => 'সাইটের বিবরণ (Google-এ দেখায়)', 'default' => 'দেশ ও বিদেশের সর্বশেষ খবর এবং সফল মানুষের অনুপ্রেরণার গল্প।', 'max' => 300],

        // ---- branding
        'logo' => ['group' => 'branding', 'type' => 'image', 'label' => 'লোগো (হেডার) — স্বচ্ছ PNG ভালো', 'width' => 600],
        'logo_footer' => ['group' => 'branding', 'type' => 'image', 'label' => 'ফুটার লোগো (ফাঁকা থাকলে হেডার লোগো)', 'width' => 600],
        'favicon' => ['group' => 'branding', 'type' => 'image', 'label' => 'ফেভিকন (বর্গাকার PNG)', 'width' => 96],
        'share_image' => ['group' => 'branding', 'type' => 'image', 'label' => 'শেয়ার ইমেজ (Facebook-এ ছবি না থাকলে)', 'width' => 1200],
        'color_primary' => ['group' => 'branding', 'type' => 'color', 'label' => 'প্রধান রং (বাটন, শিরোনামের দাগ)', 'default' => '#c8102e'],
        'color_header' => ['group' => 'branding', 'type' => 'color', 'label' => 'ভিডিও ও ফুটার ব্যান্ডের রং', 'default' => '#b3171f'],
        'color_link_hover' => ['group' => 'branding', 'type' => 'color', 'label' => 'লিংক হোভার রং', 'default' => '#c8102e'],

        // ---- layout & pagination
        'pagination_mode' => ['group' => 'layout', 'type' => 'select', 'label' => 'পেজিনেশনের ধরন', 'default' => 'load_more',
            'options' => ['numbers' => 'পেজ নম্বর (১ ২ ৩…)', 'load_more' => '"আরও দেখুন" বাটন', 'infinite' => 'স্ক্রল করলে নিজে নিজে লোড (infinite)']],
        'per_page_category' => ['group' => 'layout', 'type' => 'number', 'label' => 'বিভাগ/ট্যাগ পেজে প্রতি পেজে সংবাদ', 'default' => 15, 'min' => 4, 'max' => 60],
        'per_page_search' => ['group' => 'layout', 'type' => 'number', 'label' => 'সার্চ রেজাল্টে প্রতি পেজে সংবাদ', 'default' => 15, 'min' => 4, 'max' => 60],
        'per_page_videos' => ['group' => 'layout', 'type' => 'number', 'label' => 'ভিডিও পেজে প্রতি পেজে ভিডিও', 'default' => 12, 'min' => 4, 'max' => 60],
        'home_latest_count' => ['group' => 'layout', 'type' => 'number', 'label' => 'হোমে "সর্বশেষ" তালিকার সংখ্যা', 'default' => 8, 'min' => 3, 'max' => 20],
        'home_video_count' => ['group' => 'layout', 'type' => 'number', 'label' => 'হোমের ভিডিও সেকশনে ভিডিও সংখ্যা', 'default' => 4, 'min' => 2, 'max' => 8],
        'home_video_enabled' => ['group' => 'layout', 'type' => 'toggle', 'label' => 'হোমে ভিডিও সেকশন দেখান', 'default' => true],
        'home_video_after' => ['group' => 'layout', 'type' => 'number', 'label' => 'ভিডিও সেকশন কয়টি ব্লকের পরে বসবে (০ = সবার উপরে)', 'default' => 0, 'min' => 0, 'max' => 20],
        'home_ad_every' => ['group' => 'layout', 'type' => 'number', 'label' => 'প্রতি কয়টি ব্লকের পর মাঝের ব্যানার বিজ্ঞাপন (০ = বন্ধ)', 'default' => 1, 'min' => 0, 'max' => 10],
        'show_breaking' => ['group' => 'layout', 'type' => 'toggle', 'label' => 'ব্রেকিং নিউজ টিকার দেখান', 'default' => true],

        // ---- contact & social
        'contact_email' => ['group' => 'contact', 'type' => 'text', 'label' => 'ইমেইল', 'default' => '', 'max' => 120],
        'contact_phone' => ['group' => 'contact', 'type' => 'text', 'label' => 'ফোন', 'default' => '', 'max' => 60],
        'contact_address' => ['group' => 'contact', 'type' => 'textarea', 'label' => 'ঠিকানা', 'default' => '', 'max' => 300],
        'editor_name' => ['group' => 'contact', 'type' => 'text', 'label' => 'সম্পাদক ও প্রকাশকের নাম', 'default' => '', 'max' => 120],
        'social_facebook' => ['group' => 'contact', 'type' => 'text', 'label' => 'Facebook লিংক', 'default' => '', 'max' => 250],
        'social_youtube' => ['group' => 'contact', 'type' => 'text', 'label' => 'YouTube লিংক', 'default' => '', 'max' => 250],
        'social_x' => ['group' => 'contact', 'type' => 'text', 'label' => 'X (Twitter) লিংক', 'default' => '', 'max' => 250],
        'social_linkedin' => ['group' => 'contact', 'type' => 'text', 'label' => 'LinkedIn লিংক', 'default' => '', 'max' => 250],

        // ---- footer
        'footer_text' => ['group' => 'footer', 'type' => 'textarea', 'label' => 'ফুটারের নিচের লেখা (কপিরাইট)', 'default' => '', 'max' => 400],
        'footer_links' => ['group' => 'footer', 'type' => 'textarea', 'label' => 'ফুটার লিংক — প্রতি লাইনে একটি:  নাম | লিংক', 'default' => '', 'max' => 1200],

        // ---- seo
        'ga_id' => ['group' => 'seo', 'type' => 'text', 'label' => 'Google Analytics ID (G-XXXXXXX)', 'default' => '', 'max' => 30],
    ],
];
