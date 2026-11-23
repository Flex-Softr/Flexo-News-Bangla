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
        'fonts' => 'ফন্ট',
        'layout' => 'হোম পেজ ও পেজিনেশন',
        'contact' => 'যোগাযোগ ও সোশ্যাল',
        'media' => 'ছবি ও মিডিয়া',
        'footer' => 'ফুটার',
        'seo' => 'SEO ও অ্যানালিটিক্স',
        'push' => 'পুশ নোটিফিকেশন',
        'mail' => 'ইমেইল (পাসওয়ার্ড রিসেটের জন্য)',
    ],

    'fields' => [
        // ---- images (used on every upload; "image optimizer" in Admin -> মিডিয়া re-applies them to old photos)
        'image_max_width' => ['group' => 'media', 'type' => 'number', 'label' => 'ছবির সর্বোচ্চ চওড়া (px) — এর বেশি হলে ছোট হয়ে সংরক্ষিত হয়', 'default' => 1600, 'min' => 800, 'max' => 3000],
        'image_quality' => ['group' => 'media', 'type' => 'number', 'label' => 'ছবির কোয়ালিটি (৫০-৯৫; কম = ফাইল ছোট, দ্রুত লোড)', 'default' => 82, 'min' => 50, 'max' => 95],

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

        // ---- fonts (dropdown lists come from config/fonts.php + Admin -> ফন্ট uploads)
        'font_body' => ['group' => 'fonts', 'type' => 'font', 'label' => 'প্রাইমারি ফন্ট — সংবাদের লেখা ও সাধারণ টেক্সট', 'default' => 'noto-sans'],
        'font_heading' => ['group' => 'fonts', 'type' => 'font', 'label' => 'হেডিং ফন্ট — শিরোনাম ও সেকশনের নাম', 'default' => 'noto-sans'],
        'font_secondary' => ['group' => 'fonts', 'type' => 'font', 'label' => 'সেকেন্ডারি ফন্ট — মেনু, তারিখ, ক্যাপশন, বাটন', 'default' => 'noto-sans'],

        // ---- photo card: edited on its own page (Admin -> ফটো কার্ড), so 'hidden' from this form
        'card_template' => ['hidden' => true, 'group' => 'card', 'type' => 'select', 'label' => 'ফটো কার্ডের ডিজাইন', 'default' => 'classic',
            'options' => ['classic' => 'ক্লাসিক', 'gradient' => 'গ্র্যাডিয়েন্ট', 'panel' => 'ব্ল্যাক প্যানেল', 'mono' => 'মনোক্রোম', 'quote' => 'কোট কার্ড', 'overlay' => 'ফুল ফটো']],
        'card_size' => ['hidden' => true, 'group' => 'card', 'type' => 'select', 'label' => 'কার্ডের সাইজ', 'default' => 'square',
            'options' => ['square' => 'স্কোয়ার ১০৮০×১০৮০', 'portrait' => 'পোর্ট্রেট ১০৮০×১৩৫০', 'landscape' => 'ল্যান্ডস্কেপ ১২০০×৬৩০']],
        'card_font' => ['hidden' => true, 'group' => 'card', 'type' => 'font', 'label' => 'কার্ডের শিরোনাম ফন্ট', 'default' => 'noto-sans'],
        'card_cta' => ['hidden' => true, 'group' => 'card', 'type' => 'text', 'label' => 'কার্ডের নিচের লেখা', 'default' => 'বিস্তারিত কমেন্টে', 'max' => 40],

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
        'ga_id' => ['group' => 'seo', 'type' => 'text', 'label' => 'Google Analytics 4 Measurement ID', 'default' => '', 'max' => 30, 'pattern' => '/^G-[A-Z0-9]{4,15}$/',
            'help' => 'analytics.google.com -> Admin -> Data streams -> Web -> "Measurement ID" (G-XXXXXXXXXX)। ফাঁকা রাখলে ট্র্যাকিং বন্ধ।'],
        'gsc_verify' => ['group' => 'seo', 'type' => 'text', 'label' => 'Google Search Console যাচাই কোড', 'default' => '', 'max' => 100, 'pattern' => '/^[A-Za-z0-9_\-]{20,100}$/',
            'help' => 'search.google.com/search-console -> Add property (URL prefix) -> "HTML tag" বেছে নিন -> content="..." এর ভেতরের কোডটুকু এখানে দিন। তারপর Sitemaps-এ sitemap.xml ও sitemap-news.xml সাবমিট করুন।'],
        'bing_verify' => ['group' => 'seo', 'type' => 'text', 'label' => 'Bing Webmaster যাচাই কোড (ঐচ্ছিক)', 'default' => '', 'max' => 100, 'pattern' => '/^[A-Za-z0-9_\-]{16,100}$/'],

        // ---- outgoing email: used for "forgot password". Create an address in cPanel -> Email Accounts and use its SMTP details.
        'mail_host' => ['group' => 'mail', 'type' => 'text', 'label' => 'SMTP Host (যেমন mail.yourdomain.com)', 'default' => '', 'max' => 120,
            'help' => 'cPanel -> Email Accounts -> Connect Devices থেকে "Outgoing Server" দেখুন। ফাঁকা রাখলে সার্ভারের ডিফল্ট ইমেইল পদ্ধতি ব্যবহার হবে।'],
        'mail_port' => ['group' => 'mail', 'type' => 'number', 'label' => 'SMTP পোর্ট (সাধারণত 465 বা 587)', 'default' => 465, 'min' => 1, 'max' => 65535],
        'mail_encryption' => ['group' => 'mail', 'type' => 'select', 'label' => 'এনক্রিপশন', 'default' => 'ssl', 'options' => ['ssl' => 'SSL (পোর্ট 465)', 'tls' => 'TLS (পোর্ট 587)', 'none' => 'কোনোটি নয়']],
        'mail_username' => ['group' => 'mail', 'type' => 'text', 'label' => 'SMTP ইউজার (পুরো ইমেইল ঠিকানা)', 'default' => '', 'max' => 150],
        'mail_password' => ['group' => 'mail', 'type' => 'secret', 'label' => 'SMTP পাসওয়ার্ড', 'default' => '', 'max' => 200],
        'mail_from_address' => ['group' => 'mail', 'type' => 'text', 'label' => 'প্রেরকের ইমেইল (From)', 'default' => '', 'max' => 150],

        // ---- push notifications (OneSignal, free plan is enough to start)
        'push_enabled' => ['group' => 'push', 'type' => 'toggle', 'label' => 'ওয়েব পুশ নোটিফিকেশন চালু করুন', 'default' => false],
        'onesignal_app_id' => ['group' => 'push', 'type' => 'text', 'label' => 'OneSignal App ID', 'default' => '', 'max' => 60, 'pattern' => '/^[0-9a-fA-F\-]{30,40}$/',
            'help' => 'onesignal.com -> New App -> Web -> Site URL = আপনার ডোমেইন। Settings -> Keys & IDs থেকে App ID নিন।'],
        'onesignal_api_key' => ['group' => 'push', 'type' => 'secret', 'label' => 'OneSignal REST API Key', 'default' => '', 'max' => 200,
            'help' => 'একই পেজ থেকে। নিরাপত্তার জন্য সেভ করার পর আর দেখানো হয় না; বদলাতে চাইলে নতুন কী লিখুন, না চাইলে ফাঁকা রাখুন।'],
    ],
];
