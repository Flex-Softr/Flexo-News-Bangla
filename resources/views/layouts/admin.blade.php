<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="media-url" content="{{ route('admin.media.index') }}">
    @if (setting('favicon'))<link rel="icon" href="{{ upload_url(setting('favicon')) }}">@endif
    <title>@yield('title', 'অ্যাডমিন') | {{ setting('site_name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}?v={{ filemtime(public_path('css/fonts.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <style>{!! app(\App\Services\FontService::class)->customFaceCss() !!}</style>
    <script>
        // remember sidebar state before first paint (no flash); localStorage can be blocked, so guard it
        try { if (window.innerWidth > 900 && localStorage.getItem('adm.sb') === 'rail') { document.documentElement.classList.add('sb-rail'); } } catch (e) {}
    </script>
    @stack('head')
</head>
<body class="admin">
<aside class="sidebar" id="sidebar">
    <div class="sidebar__top">
        <a class="sidebar__brand" href="{{ route('admin.dashboard') }}" title="{{ setting('site_name') }}">
            @if (setting('logo'))<img src="{{ upload_url(setting('logo')) }}" alt="{{ setting('site_name') }}">@else<span class="sidebar__mark">{{ mb_substr(setting('site_name'), 0, 1) }}</span><span class="sidebar__name">{{ setting('site_name') }}</span>@endif
        </a>
        <button type="button" class="iconbtn sidebar__close" data-sidebar-close aria-label="মেনু বন্ধ করুন">✕</button>
    </div>

    @include('layouts.partials.admin-nav')

    <div class="sidebar__user">
        <span class="avatar" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
        <span class="sidebar__who"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->role->label() }}</small></span>
        <form method="post" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="iconbtn" title="লগআউট" aria-label="লগআউট">
                <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
            </button>
        </form>
    </div>
</aside>
<div class="overlay" data-sidebar-close></div>

<div class="main">
    <header class="topbar">
        <button type="button" class="iconbtn" id="sidebar-toggle" aria-controls="sidebar" aria-label="মেনু খুলুন/বন্ধ করুন" title="মেনু">
            <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <span class="topbar__title">@yield('title', 'ড্যাশবোর্ড')</span>
        <a class="btn btn--ghost btn--sm" href="{{ route('home') }}" target="_blank" rel="noopener">সাইট দেখুন ↗</a>
    </header>

    <div class="content">
        @if (session('success'))
            <div class="alert alert--ok">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert--err">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert--err">
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        @yield('content')
    </div>
</div>
<script src="{{ asset('js/photocard.js') }}?v={{ filemtime(public_path('js/photocard.js')) }}" defer></script>
<script src="{{ asset('js/media.js') }}?v={{ filemtime(public_path('js/media.js')) }}" defer></script>
<script src="{{ asset('js/passfield.js') }}?v={{ filemtime(public_path('js/passfield.js')) }}" defer></script>
<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
