<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.seo', ['seo' => $seo])
    <link rel="alternate" type="application/rss+xml" title="{{ setting('site_name') }}" href="{{ route('feed') }}">
    <link rel="icon" href="{{ setting('favicon') ? upload_url(setting('favicon')) : asset('favicon.ico') }}">
    {{-- Fonts are self-hosted (public/fonts). Preload the Bangla file: it is needed for first paint. --}}
    <link rel="preload" href="{{ asset('fonts/noto-sans-bengali-bengali-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    {{-- ?v=filemtime busts browser cache automatically whenever a file changes --}}
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}?v={{ filemtime(public_path('css/fonts.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
    {{-- Colours chosen in Admin -> Site settings (hex values are validated on save). --}}
    @php
        $fonts = app(\App\Services\FontService::class);
        // header colours the owner overrode (blank = the chosen design's own colours)
        $own = array_filter([
            '--hdr-bg' => setting('theme_header_bg'), '--hdr-fg' => setting('theme_header_text'),
            '--nav-bg' => setting('theme_nav_bg'), '--nav-fg' => setting('theme_nav_text'),
        ], fn ($v) => preg_match('/^#[0-9a-fA-F]{6}$/', (string) $v));
        $themeCss = $own ? '.site-header.hdr{'.collect($own)->map(fn ($v, $k) => "$k:$v")->implode(';').'}' : '';
    @endphp
    <style>{!! $fonts->customFaceCss() !!}:root{--brand:{{ setting('color_primary') }};--band:{{ setting('color_header') }};--hover:{{ setting('color_link_hover') }};--font:{!! $fonts->stack(setting('font_body')) !!};--font-head:{!! $fonts->stack(setting('font_heading')) !!};--font-2:{!! $fonts->stack(setting('font_secondary')) !!};--wrap:{{ (int) setting('theme_width') }}px;--radius:{{ (int) setting('theme_radius') }}px;--logo-h:{{ (int) setting('header_logo_height') }}px;--nav-fs:{{ ['sm'=>'1rem','lg'=>'1.25rem'][setting('nav_size')] ?? '1.12rem' }}}{!! $themeCss !!}</style>
    @if (setting('gsc_verify'))<meta name="google-site-verification" content="{{ setting('gsc_verify') }}">@endif
    @if (setting('bing_verify'))<meta name="msvalidate.01" content="{{ setting('bing_verify') }}">@endif
    <script>document.documentElement.className+=' js'</script>
    @if (app(\App\Services\PushDispatcher::class)->ownDriver())
        <script src="{{ asset('js/push.js') }}" defer data-key="{{ app(\App\Services\PushKeys::class)->publicKey() }}" data-delay="{{ (int) setting('push_prompt_delay') }}" data-site="{{ setting('site_name') }}"></script>
    @elseif (setting('push_enabled') && app(\App\Services\PushDispatcher::class)->driver() === 'onesignal' && setting('onesignal_app_id'))
        {{-- Web push (OneSignal). The service worker file is public/OneSignalSDKWorker.js --}}
        <script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
        <script>window.OneSignalDeferred=window.OneSignalDeferred||[];OneSignalDeferred.push(function(OneSignal){return OneSignal.init({appId:@json(setting('onesignal_app_id')),notifyButton:{enable:true,text:{'tip.state.unsubscribed':'নোটিফিকেশন চালু করুন','tip.state.subscribed':'নোটিফিকেশন চালু আছে'}}})});</script>
    @endif
    @if (setting('ga_id'))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ setting('ga_id') }}"></script>
        <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config',@json(setting('ga_id')))</script>
    @endif
</head>
<body>
<div id="loader" class="loader" aria-hidden="true"></div>
<a class="skip" href="#main">মূল কনটেন্টে যান</a>

@php
    $logo = upload_url(setting('logo'));
@endphp

@include('partials.header.index')

{{-- Slide-out menu (like the reference site): categories with sub-categories --}}
<div class="drawer-overlay" data-drawer-close hidden></div>
<aside class="drawer" id="drawer" aria-label="সাইট মেনু" aria-hidden="true">
    <div class="drawer__head">
        <a href="{{ route('home') }}">@if ($logo)<img src="{{ $logo }}" alt="{{ setting('site_name') }}" height="48">@else<b>{{ setting('site_name') }}</b>@endif</a>
        <button type="button" class="icon-btn" data-drawer-close aria-label="বন্ধ করুন">@svg('fas-xmark', 'i i--lg')</button>
    </div>
    <ul class="drawer__list">
        @include('partials.drawer-items', ['nodes' => $navTree])
    </ul>
    <div class="drawer__foot">{{ bn_fulldate(now()) }}</div>
</aside>

<main id="main" class="container">
    @yield('content')
</main>

<div class="container">@include('partials.ad', ['slot' => 'footer_banner'])</div>

@php
    $footerLinks = collect(preg_split('/\R/', (string) setting('footer_links')))
        ->map(fn ($line) => array_map('trim', explode('|', $line, 2)))
        ->filter(fn ($p) => count($p) === 2 && $p[0] !== '' && preg_match('#^(https?://|/)#', $p[1]));
    // Static pages ticked "show in footer". try/catch: the site must stay up even if the DB update has not been run yet.
    try {
        $footerPages = \App\Models\Page::query()->visible()->where('show_in_footer', true)->ordered()->get(['title', 'slug']);
    } catch (\Throwable) {
        $footerPages = collect();
    }
    $socials = array_filter([
        'fab-facebook-f' => ['Facebook', setting('social_facebook')],
        'fab-youtube' => ['YouTube', setting('social_youtube')],
        'fab-x-twitter' => ['X', setting('social_x')],
        'fab-linkedin-in' => ['LinkedIn', setting('social_linkedin')],
    ], fn ($s) => filled($s[1]) && str_starts_with($s[1], 'http'));
@endphp

<footer class="site-footer">
    <div class="site-footer__band">
        <nav class="container footer-links" aria-label="ফুটার লিংক">
            @foreach ($footerPages as $fp)<a href="{{ route('page.show', $fp->slug) }}">{{ $fp->title }}</a>@endforeach
            @foreach ($footerLinks as [$label, $url])<a href="{{ $url }}">{{ $label }}</a>@endforeach
            <a href="{{ route('news.send') }}">খবর পাঠান</a>
            <a href="{{ route('contact') }}">যোগাযোগ</a>
            <a href="{{ route('feed') }}">RSS</a>
            <a href="{{ route('sitemap') }}">সাইটম্যাপ</a>
        </nav>
    </div>
    <div class="site-footer__body">
        <div class="container footer-grid">
            <div>
                @php
                    $footerLogo = upload_url(setting('logo_footer')) ?: $logo;
                @endphp
                @if ($footerLogo)<img class="footer-logo" src="{{ $footerLogo }}" alt="{{ setting('site_name') }}" height="56" loading="lazy">@else<strong class="footer-title">{{ setting('site_name') }}</strong>@endif
                <p class="muted">{{ setting('site_description') }}</p>
                @if ($socials)
                    <p class="socials">
                        @foreach ($socials as $icon => [$name, $url])
                            <a href="{{ $url }}" target="_blank" rel="noopener nofollow" aria-label="{{ $name }}">@svg($icon, 'i')</a>
                        @endforeach
                    </p>
                @endif
            </div>
            <div class="footer-contact">
                @if (setting('editor_name'))<p><strong>সম্পাদক ও প্রকাশক:</strong> {{ setting('editor_name') }}</p>@endif
                @if (setting('contact_address'))<p>{{ setting('contact_address') }}</p>@endif
                @if (setting('contact_phone'))<p>ফোন: {{ setting('contact_phone') }}</p>@endif
                @if (setting('contact_email'))<p>ইমেইল: <a href="mailto:{{ setting('contact_email') }}">{{ setting('contact_email') }}</a></p>@endif
            </div>
        </div>
        <div class="container footer-copy">
            {{ setting('footer_text') ?: '© '.bn_digits(now()->year).' '.setting('site_name').'। সর্বস্বত্ব সংরক্ষিত।' }}
        </div>
    </div>
</footer>

@stack('scripts')
<script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
<script src="{{ asset('js/nav.js') }}?v={{ filemtime(public_path('js/nav.js')) }}" defer></script>
<script src="{{ asset('js/location.js') }}?v={{ filemtime(public_path('js/location.js')) }}" defer></script>
</body>
</html>
