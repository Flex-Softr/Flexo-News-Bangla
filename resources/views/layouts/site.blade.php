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
    @endphp
    <style>{!! $fonts->customFaceCss() !!}:root{--brand:{{ setting('color_primary') }};--band:{{ setting('color_header') }};--hover:{{ setting('color_link_hover') }};--font:{!! $fonts->stack(setting('font_body')) !!};--font-head:{!! $fonts->stack(setting('font_heading')) !!};--font-2:{!! $fonts->stack(setting('font_secondary')) !!}}</style>
    @if (setting('gsc_verify'))<meta name="google-site-verification" content="{{ setting('gsc_verify') }}">@endif
    @if (setting('bing_verify'))<meta name="msvalidate.01" content="{{ setting('bing_verify') }}">@endif
    <script>document.documentElement.className+=' js'</script>
    @if (setting('push_enabled') && setting('onesignal_app_id'))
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

<header class="site-header">
    <div class="container masthead">
        <a class="logo" href="{{ route('home') }}" aria-label="{{ setting('site_name') }}">
            @if ($logo)
                <img src="{{ $logo }}" alt="{{ setting('site_name') }}" height="64">
            @else
                <span class="logo__text">{{ setting('site_name') }}</span>
            @endif
        </a>
        <div class="masthead__ad">@include('partials.ad', ['slot' => 'header_banner'])</div>
        <div class="masthead__date">
            <strong>{{ bn_fulldate(now()) }}</strong>
            <span>{{ setting('site_tagline') }}</span>
        </div>
    </div>

    <div class="navbar">
        <nav class="container nav" aria-label="প্রধান মেনু">
            <a class="nav__home" href="{{ route('home') }}" aria-label="প্রচ্ছদ" @class(['is-active' => request()->routeIs('home')])>
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/></svg>
            </a>
            <div class="nav__scroll">
                @foreach ($menuCategories as $menuCategory)
                    <a href="{{ route('category.show', ['category' => $menuCategory->slug]) }}"
                       @class(['is-active' => request()->is('category/'.$menuCategory->slug)])>{{ $menuCategory->name }}</a>
                @endforeach
                <a href="{{ route('videos') }}" @class(['is-active' => request()->routeIs('videos', 'video.show')])>ভিডিও</a>
            </div>
            <div class="nav__tools">
                <button type="button" class="icon-btn" data-search-toggle aria-label="অনুসন্ধান">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                </button>
                <button type="button" class="icon-btn" data-drawer-open aria-label="মেনু খুলুন" aria-controls="drawer">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
            </div>
        </nav>
        <form class="search" action="{{ route('search') }}" method="get" role="search" hidden data-search>
            <div class="container search__inner">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="খুঁজুন…" aria-label="অনুসন্ধান" minlength="2" maxlength="80" required>
                <button type="submit">খুঁজুন</button>
            </div>
        </form>
    </div>
</header>

{{-- Slide-out menu (like the reference site): categories with sub-categories --}}
<div class="drawer-overlay" data-drawer-close hidden></div>
<aside class="drawer" id="drawer" aria-label="সাইট মেনু" aria-hidden="true">
    <div class="drawer__head">
        <a href="{{ route('home') }}">@if ($logo)<img src="{{ $logo }}" alt="{{ setting('site_name') }}" height="48">@else<b>{{ setting('site_name') }}</b>@endif</a>
        <button type="button" class="icon-btn" data-drawer-close aria-label="বন্ধ করুন">✕</button>
    </div>
    <ul class="drawer__list">
        @foreach ($menuCategories as $menuCategory)
            <li>
                @if ($menuCategory->children->isNotEmpty())
                    <details>
                        <summary>{{ $menuCategory->name }}</summary>
                        <ul>
                            <li><a href="{{ route('category.show', ['category' => $menuCategory->slug]) }}">সব {{ $menuCategory->name }}</a></li>
                            @foreach ($menuCategory->children as $child)
                                <li><a href="{{ route('category.show', ['category' => $child->slug]) }}">{{ $child->name }}</a></li>
                            @endforeach
                        </ul>
                    </details>
                @else
                    <a href="{{ route('category.show', ['category' => $menuCategory->slug]) }}">{{ $menuCategory->name }}</a>
                @endif
            </li>
        @endforeach
        <li><a href="{{ route('videos') }}">ভিডিও</a></li>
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
    $socials = array_filter([
        'f' => ['Facebook', setting('social_facebook')],
        '▶' => ['YouTube', setting('social_youtube')],
        '𝕏' => ['X', setting('social_x')],
        'in' => ['LinkedIn', setting('social_linkedin')],
    ], fn ($s) => filled($s[1]) && str_starts_with($s[1], 'http'));
@endphp

<footer class="site-footer">
    <div class="site-footer__band">
        <nav class="container footer-links" aria-label="ফুটার লিংক">
            @foreach ($footerLinks as [$label, $url])<a href="{{ $url }}">{{ $label }}</a>@endforeach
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
                            <a href="{{ $url }}" target="_blank" rel="noopener nofollow" aria-label="{{ $name }}">{{ $icon }}</a>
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
</body>
</html>
