<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.seo', ['seo' => $seo])
    <link rel="alternate" type="application/rss+xml" title="{{ config('portal.name') }}" href="{{ route('feed') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    {{-- ?v=filemtime busts browser cache automatically whenever the CSS file changes --}}
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
</head>
<body>
<a class="skip" href="#main">মূল কনটেন্টে যান</a>

<header class="site-header">
    <div class="container topbar">
        <span class="topbar__date">{{ bn_date(now()) }}</span>
        <a class="topbar__link" href="{{ route('feed') }}">RSS</a>
    </div>
    <div class="container masthead">
        <a class="logo" href="{{ route('home') }}">{{ config('portal.name') }}</a>
        <form class="search" action="{{ route('search') }}" method="get" role="search">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="খুঁজুন…" aria-label="অনুসন্ধান" minlength="2" maxlength="80" required>
            <button type="submit">খুঁজুন</button>
        </form>
    </div>
    <nav class="container nav" aria-label="প্রধান মেনু">
        <a href="{{ route('home') }}" @class(['is-active' => request()->routeIs('home')])>প্রচ্ছদ</a>
        @foreach ($menuCategories as $menuCategory)
            <a href="{{ route('category.show', ['category' => $menuCategory->slug]) }}"
               @class(['is-active' => request()->is('category/'.$menuCategory->slug)])>{{ $menuCategory->name }}</a>
        @endforeach
    </nav>
</header>

<main id="main" class="container">
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <strong class="footer-title">{{ config('portal.name') }}</strong>
            <p>{{ config('portal.description') }}</p>
        </div>
        <div>
            <strong class="footer-title">বিভাগ</strong>
            <ul>
                @foreach ($menuCategories as $menuCategory)
                    <li><a href="{{ route('category.show', ['category' => $menuCategory->slug]) }}">{{ $menuCategory->name }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <strong class="footer-title">লিংক</strong>
            <ul>
                <li><a href="{{ route('feed') }}">RSS ফিড</a></li>
                <li><a href="{{ route('sitemap') }}">সাইটম্যাপ</a></li>
            </ul>
        </div>
    </div>
    <div class="container footer-copy">© {{ bn_digits(now()->year) }} {{ config('portal.name') }}। সর্বস্বত্ব সংরক্ষিত।</div>
</footer>

<script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
</body>
</html>
