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
        'theme' => 'থিম ও হেডার',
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
        'site_name_bn' => ['group' => 'general', 'type' => 'text', 'label' => 'সাইটের বাংলা নাম (গুগল সার্চে বাংলায় খুঁজলে পেতে সাহায্য করে)', 'default' => '', 'max' => 80],
        'site_tagline' => ['group' => 'general', 'type' => 'text', 'label' => 'ট্যাগলাইন', 'default' => 'সাফল্যের গল্প, সবার আগে', 'max' => 120],
        'site_description' => ['group' => 'general', 'type' => 'textarea', 'label' => 'সাইটের বিবরণ (Google-এ দেখায়)', 'default' => 'দেশ ও বিদেশের সর্বশেষ খবর এবং সফল মানুষের অনুপ্রেরণার গল্প।', 'max' => 300],

        // ---- the automatic header menu (categories) can start with "সর্বশেষ" and end with "ভিডিও"
        'menu_latest_show' => ['group' => 'theme', 'type' => 'toggle', 'label' => 'মেনুর শুরুতে "সর্বশেষ" লিংক (সব সংবাদের তালিকা)', 'default' => true],
        'menu_latest_label' => ['group' => 'theme', 'type' => 'text', 'label' => '"সর্বশেষ" লিংকের নাম', 'default' => 'সর্বশেষ', 'allow_empty' => false, 'max' => 40],
        'menu_videos_show' => ['group' => 'theme', 'type' => 'toggle', 'label' => 'মেনুর শেষে "ভিডিও" লিংক (ভিডিও পেজ)', 'default' => true],

        // ---- byline shown when no প্রতিনিধি is picked on a story
        'byline_default_name' => ['group' => 'general', 'type' => 'text', 'label' => 'প্রতিনিধি না বাছলে সংবাদে যে নাম দেখাবে', 'default' => 'ডেস্ক রিপোর্ট', 'max' => 80],
        'byline_default_designation' => ['group' => 'general', 'type' => 'text', 'label' => 'ওই নামের নিচের লেখা (ঐচ্ছিক)', 'default' => '', 'max' => 120],
        'byline_default_photo' => ['group' => 'general', 'type' => 'image', 'label' => 'ওই নামের ছবি (ফাঁকা থাকলে ফেভিকন, তা-ও না থাকলে আইকন)', 'width' => 400],

        // ---- branding
        'logo' => ['group' => 'branding', 'type' => 'image', 'label' => 'লোগো (হেডার) — স্বচ্ছ PNG ভালো', 'width' => 600],
        'logo_footer' => ['group' => 'branding', 'type' => 'image', 'label' => 'ফুটার লোগো (ফাঁকা থাকলে হেডার লোগো)', 'width' => 600],
        'favicon' => ['group' => 'branding', 'type' => 'image', 'label' => 'ফেভিকন (বর্গাকার PNG)', 'width' => 96],
        'logo_dark' => ['group' => 'branding', 'type' => 'image', 'label' => 'হালকা/সাদা লোগো (ডার্ক হেডারের জন্য, ঐচ্ছিক)', 'width' => 600],
        'share_image' => ['group' => 'branding', 'type' => 'image', 'label' => 'শেয়ার ইমেজ (Facebook-এ ছবি না থাকলে)', 'width' => 1200],
        'color_primary' => ['hidden' => true, 'group' => 'branding', 'type' => 'color', 'label' => 'প্রধান রং (বাটন, শিরোনামের দাগ)', 'default' => '#c8102e'],
        'color_header' => ['hidden' => true, 'group' => 'branding', 'type' => 'color', 'label' => 'ভিডিও ও ফুটার ব্যান্ডের রং', 'default' => '#b3171f'],
        'color_link_hover' => ['hidden' => true, 'group' => 'branding', 'type' => 'color', 'label' => 'লিংক হোভার রং', 'default' => '#c8102e'],

        // ---- theme & header: edited on its own page (Admin -> থিম ও হেডার), so 'hidden' from the general settings form
        'header_style' => ['hidden' => true, 'group' => 'theme', 'type' => 'select', 'label' => 'হেডারের ডিজাইন', 'default' => 'classic',
            'options' => ['classic' => 'ক্লাসিক', 'centered' => 'সেন্টার্ড', 'compact' => 'কমপ্যাক্ট', 'dark' => 'ডার্ক', 'brand' => 'ব্র্যান্ড বার', 'magazine' => 'ম্যাগাজিন']],
        'header_sticky' => ['hidden' => true, 'group' => 'theme', 'type' => 'toggle', 'label' => 'স্ক্রল করলে মেনু উপরে আটকে থাকবে', 'default' => true],
        'header_show_ad' => ['hidden' => true, 'group' => 'theme', 'type' => 'toggle', 'label' => 'হেডারে ব্যানার বিজ্ঞাপন', 'default' => true],
        'header_show_date' => ['hidden' => true, 'group' => 'theme', 'type' => 'toggle', 'label' => 'তারিখ দেখান', 'default' => true],
        'header_show_tagline' => ['hidden' => true, 'group' => 'theme', 'type' => 'toggle', 'label' => 'ট্যাগলাইন দেখান', 'default' => true],
        'header_show_social' => ['hidden' => true, 'group' => 'theme', 'type' => 'toggle', 'label' => 'সোশ্যাল আইকন দেখান', 'default' => true],
        'header_show_search' => ['hidden' => true, 'group' => 'theme', 'type' => 'toggle', 'label' => 'সার্চ বাটন', 'default' => true],
        'header_show_home' => ['hidden' => true, 'group' => 'theme', 'type' => 'toggle', 'label' => 'হোম আইকন', 'default' => true],
        'header_logo_height' => ['hidden' => true, 'group' => 'theme', 'type' => 'number', 'label' => 'লোগোর উচ্চতা (px)', 'default' => 64, 'min' => 32, 'max' => 120],
        'nav_size' => ['hidden' => true, 'group' => 'theme', 'type' => 'select', 'label' => 'মেনুর লেখার সাইজ', 'default' => 'md', 'options' => ['sm' => 'ছোট', 'md' => 'মাঝারি', 'lg' => 'বড়']],
        'nav_align' => ['hidden' => true, 'group' => 'theme', 'type' => 'select', 'label' => 'মেনুর অবস্থান', 'default' => 'start', 'options' => ['start' => 'বামে', 'center' => 'মাঝখানে']],
        'theme_header_bg' => ['hidden' => true, 'group' => 'theme', 'type' => 'color', 'label' => 'হেডারের ব্যাকগ্রাউন্ড', 'default' => ''],
        'theme_header_text' => ['hidden' => true, 'group' => 'theme', 'type' => 'color', 'label' => 'হেডারের লেখার রং', 'default' => ''],
        'theme_nav_bg' => ['hidden' => true, 'group' => 'theme', 'type' => 'color', 'label' => 'মেনু বারের ব্যাকগ্রাউন্ড', 'default' => ''],
        'theme_nav_text' => ['hidden' => true, 'group' => 'theme', 'type' => 'color', 'label' => 'মেনুর লেখার রং', 'default' => ''],
        'theme_width' => ['hidden' => true, 'group' => 'theme', 'type' => 'select', 'label' => 'কনটেন্টের প্রস্থ', 'default' => '1240', 'options' => ['1140' => 'সরু (১১৪০px)', '1240' => 'স্বাভাবিক (১২৪০px)', '1400' => 'চওড়া (১৪০০px)']],
        'theme_radius' => ['hidden' => true, 'group' => 'theme', 'type' => 'select', 'label' => 'ছবির কোণ', 'default' => '4', 'options' => ['0' => 'সোজা', '4' => 'সামান্য গোল', '8' => 'গোল', '14' => 'বেশি গোল']],

        // ---- locations & home widgets: edited on their own pages (লোকেশন, হোম সাজান)
        'location_levels' => ['hidden' => true, 'group' => 'location', 'type' => 'text', 'label' => 'স্তরের নাম (কমা দিয়ে)', 'default' => 'বিভাগ,জেলা,উপজেলা,ইউনিয়ন,ওয়ার্ড', 'max' => 200],
        'locations_required' => ['hidden' => true, 'group' => 'location', 'type' => 'toggle', 'label' => 'সংবাদে লোকেশন বাধ্যতামূলক', 'default' => false],
        'home_loc_enabled' => ['hidden' => true, 'group' => 'location', 'type' => 'toggle', 'label' => 'হোমে লোকেশন সেকশন', 'default' => true],
        'home_loc_title' => ['hidden' => true, 'group' => 'location', 'type' => 'text', 'label' => 'সেকশনের নাম', 'default' => 'এলাকার খবর', 'max' => 60],
        'home_loc_root' => ['hidden' => true, 'group' => 'location', 'type' => 'number', 'label' => 'কোন লোকেশনের নিচের স্তর দেখাবে (০ = সবার উপরের স্তর)', 'default' => 0, 'min' => 0, 'max' => 99999999],
        'home_loc_style' => ['hidden' => true, 'group' => 'location', 'type' => 'select', 'label' => 'ধরন', 'default' => 'tabs', 'options' => ['tabs' => 'ট্যাব', 'filter' => 'ফিল্টার (ড্রপডাউন)']],
        'home_loc_after' => ['hidden' => true, 'group' => 'location', 'type' => 'number', 'label' => 'কয়টি ব্লকের পরে বসবে (০ = সবার উপরে)', 'default' => 1, 'min' => 0, 'max' => 50],
        'home_loc_limit' => ['hidden' => true, 'group' => 'location', 'type' => 'number', 'label' => 'প্রতিবার কয়টি সংবাদ', 'default' => 6, 'min' => 3, 'max' => 12],
        'menu_mode' => ['hidden' => true, 'group' => 'location', 'type' => 'select', 'label' => 'হেডার মেনুর ধরন', 'default' => 'auto', 'options' => ['auto' => 'অটো (বিভাগ থেকে)', 'custom' => 'কাস্টম (মেনু বিল্ডার)']],
        'sidebar_archive' => ['hidden' => true, 'group' => 'location', 'type' => 'toggle', 'label' => 'ডান পাশে আর্কাইভ উইজেট', 'default' => true],

        'show_print_button' => ['group' => 'layout', 'type' => 'toggle', 'label' => 'সংবাদের নিচে "প্রিন্ট" বাটন দেখান', 'default' => true],

        // ---- fonts (dropdown lists come from config/fonts.php + Admin -> ফন্ট uploads)
        'font_body' => ['group' => 'fonts', 'type' => 'font', 'label' => 'প্রাইমারি ফন্ট — সংবাদের লেখা ও সাধারণ টেক্সট', 'default' => 'solaiman-lipi'],
        'font_heading' => ['group' => 'fonts', 'type' => 'font', 'label' => 'হেডিং ফন্ট — শিরোনাম ও সেকশনের নাম', 'default' => 'kalpurush'],
        'font_secondary' => ['group' => 'fonts', 'type' => 'font', 'label' => 'সেকেন্ডারি ফন্ট — মেনু, তারিখ, ক্যাপশন, বাটন', 'default' => 'noto-serif'],

        // ---- sidebar: edited on its own page (Admin -> সাইডবার), so 'hidden' from this form
        'sidebar_widgets' => ['hidden' => true, 'group' => 'location', 'type' => 'text', 'label' => 'সাইডবার উইজেটের ক্রম', 'default' => ''],
        'sidebar_position' => ['hidden' => true, 'group' => 'location', 'type' => 'select', 'label' => 'সাইডবার কোন পাশে', 'default' => 'right', 'options' => ['right' => 'ডান পাশে', 'left' => 'বাম পাশে']],
        'sidebar_on_home' => ['hidden' => true, 'group' => 'location', 'type' => 'toggle', 'label' => 'হোমে সাইডবার', 'default' => true],
        'sidebar_on_category' => ['hidden' => true, 'group' => 'location', 'type' => 'toggle', 'label' => 'বিভাগের পেজে সাইডবার', 'default' => true],
        'sidebar_on_article' => ['hidden' => true, 'group' => 'location', 'type' => 'toggle', 'label' => 'সংবাদের পেজে সাইডবার', 'default' => true],
        'sidebar_on_other' => ['hidden' => true, 'group' => 'location', 'type' => 'toggle', 'label' => 'অন্যান্য পেজে সাইডবার', 'default' => true],

        // ---- photo card: edited on its own page (Admin -> ফটো কার্ড), so 'hidden' from this form
        'card_template' => ['hidden' => true, 'group' => 'card', 'type' => 'select', 'label' => 'ফটো কার্ডের ডিজাইন', 'default' => 'bulletin',
            'options' => ['bulletin' => 'ডিপ রেড বুলেটিন (দুরন্ত টাইমস স্টাইল)', 'classic' => 'ক্লাসিক', 'gradient' => 'গ্র্যাডিয়েন্ট', 'panel' => 'ব্ল্যাক প্যানেল', 'mono' => 'মনোক্রোম', 'quote' => 'কোট কার্ড', 'overlay' => 'ফুল ফটো']],
        'card_size' => ['hidden' => true, 'group' => 'card', 'type' => 'select', 'label' => 'কার্ডের সাইজ', 'default' => 'square',
            'options' => ['square' => 'স্কোয়ার ১০৮০×১০৮০', 'portrait' => 'পোর্ট্রেট ১০৮০×১৩৫০', 'landscape' => 'ল্যান্ডস্কেপ ১২০০×৬৩০']],
        'card_font' => ['hidden' => true, 'group' => 'card', 'type' => 'font', 'label' => 'কার্ডের শিরোনাম ফন্ট', 'default' => 'noto-sans'],
        'card_cta' => ['hidden' => true, 'allow_empty' => true, 'group' => 'card', 'type' => 'text', 'label' => 'কার্ডের নিচের লেখা', 'default' => 'বিস্তারিত কমেন্টে', 'max' => 40],

        // ---- layout & pagination
        'pagination_mode' => ['group' => 'layout', 'type' => 'select', 'label' => 'পেজিনেশনের ধরন', 'default' => 'load_more',
            'options' => ['numbers' => 'পেজ নম্বর (১ ২ ৩…)', 'load_more' => '"আরও দেখুন" বাটন', 'infinite' => 'স্ক্রল করলে নিজে নিজে লোড (infinite)']],
        'per_page_category' => ['group' => 'layout', 'type' => 'number', 'label' => 'বিভাগ/ট্যাগ পেজে প্রতি পেজে সংবাদ', 'default' => 15, 'min' => 4, 'max' => 60],
        'per_page_search' => ['group' => 'layout', 'type' => 'number', 'label' => 'সার্চ রেজাল্টে প্রতি পেজে সংবাদ', 'default' => 15, 'min' => 4, 'max' => 60],
        'per_page_videos' => ['group' => 'layout', 'type' => 'number', 'label' => 'ভিডিও পেজে প্রতি পেজে ভিডিও', 'default' => 12, 'min' => 4, 'max' => 60],
        'home_top_days' => ['group' => 'layout', 'type' => 'number', 'label' => 'হোমের ওপরের অংশে "প্রধান সংবাদ" টিক দেওয়া খবর কত দিন থাকবে (০ = যতদিন টিক আছে)', 'default' => 2, 'min' => 0, 'max' => 60],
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
        'social_instagram' => ['group' => 'contact', 'type' => 'text', 'label' => 'Instagram লিংক', 'default' => '', 'max' => 250],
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

        // ---- push notifications (own Web Push by default; OneSignal still supported)
        'push_driver' => ['group' => 'push', 'type' => 'select', 'label' => 'পুশ পদ্ধতি', 'default' => 'own',
            'options' => ['own' => 'নিজস্ব (বিনামূল্যে, কোনো তৃতীয় পক্ষ ছাড়া — সুপারিশকৃত)', 'onesignal' => 'OneSignal'],
            'help' => 'নিজস্ব পদ্ধতিতে সার্ভারে cPanel Cron বসাতে হয় (অ্যাডমিন → নোটিফিকেশন পেজে নির্দেশনা আছে)।'],
        'push_auto_breaking' => ['group' => 'push', 'type' => 'toggle', 'label' => 'ব্রেকিং নিউজ হলে নিজে থেকেই পুশ যাবে', 'default' => true],
        'push_prompt_delay' => ['group' => 'push', 'type' => 'number', 'label' => 'নতুন ভিজিটরকে কত সেকেন্ড পরে অনুমতি চাওয়া হবে', 'default' => 8, 'min' => 0, 'max' => 120],
        'push_hourly_limit' => ['group' => 'push', 'type' => 'number', 'label' => 'ঘণ্টায় সর্বোচ্চ কয়টি পুশ (স্প্যাম ঠেকাতে)', 'default' => 6, 'min' => 1, 'max' => 60],
        'push_batch' => ['group' => 'push', 'type' => 'number', 'label' => 'প্রতি মিনিটে সর্বোচ্চ কতজনকে পাঠানো হবে', 'default' => 200, 'min' => 20, 'max' => 1000,
            'help' => 'শেয়ার্ড হোস্টিংয়ে ২০০ নিরাপদ। বেশি সাবস্ক্রাইবার হলে সবার কাছে পৌঁছাতে কয়েক মিনিট লাগবে।'],
        'push_vapid_public' => ['group' => 'push', 'type' => 'text', 'label' => 'VAPID public', 'default' => '', 'hidden' => true],
        'push_vapid_private' => ['group' => 'push', 'type' => 'text', 'label' => 'VAPID private', 'default' => '', 'hidden' => true],
        'push_enabled' => ['group' => 'push', 'type' => 'toggle', 'label' => 'ওয়েব পুশ নোটিফিকেশন চালু করুন', 'default' => false],
        'onesignal_app_id' => ['group' => 'push', 'type' => 'text', 'label' => 'OneSignal App ID (শুধু OneSignal পদ্ধতির জন্য)', 'default' => '', 'max' => 60, 'pattern' => '/^[0-9a-fA-F\-]{30,40}$/',
            'help' => 'onesignal.com -> New App -> Web -> Site URL = আপনার ডোমেইন। Settings -> Keys & IDs থেকে App ID নিন।'],
        'onesignal_api_key' => ['group' => 'push', 'type' => 'secret', 'label' => 'OneSignal REST API Key', 'default' => '', 'max' => 200,
            'help' => 'একই পেজ থেকে। নিরাপত্তার জন্য সেভ করার পর আর দেখানো হয় না; বদলাতে চাইলে নতুন কী লিখুন, না চাইলে ফাঁকা রাখুন।'],
    ],
];
