<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if (setting('favicon'))<link rel="icon" href="{{ upload_url(setting('favicon')) }}">@endif
    <title>@yield('title', 'অ্যাডমিন') | {{ setting('site_name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}?v={{ filemtime(public_path('css/fonts.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <style>{!! app(\App\Services\FontService::class)->customFaceCss() !!}</style>
    @stack('head')
</head>
<body class="admin">
<aside class="sidebar">
    <a class="sidebar__brand" href="{{ route('admin.dashboard') }}">
        @if (setting('logo'))<img src="{{ upload_url(setting('logo')) }}" alt="{{ setting('site_name') }}">@else{{ setting('site_name') }}@endif
    </a>
    <nav>
        <a href="{{ route('admin.dashboard') }}" @class(['is-active' => request()->routeIs('admin.dashboard')])>ড্যাশবোর্ড</a>
        <a href="{{ route('admin.articles.index') }}" @class(['is-active' => request()->routeIs('admin.articles.index', 'admin.articles.edit')])>সংবাদ</a>
        <a href="{{ route('admin.articles.create') }}" @class(['is-active' => request()->routeIs('admin.articles.create')])>+ নতুন সংবাদ</a>
        @if (auth()->user()->isNewsDesk())
            <a href="{{ route('admin.analytics') }}" @class(['is-active' => request()->routeIs('admin.analytics')])>অ্যানালিটিক্স</a>
        @endif
        @can('manage-categories')
            <span class="sidebar__label">সাইট সাজান</span>
            <a href="{{ route('admin.categories.index') }}" @class(['is-active' => request()->routeIs('admin.categories.*')])>বিভাগ ও মেনু</a>
            <a href="{{ route('admin.home-layout.edit') }}" @class(['is-active' => request()->routeIs('admin.home-layout.*')])>হোম সাজান</a>
        @endcan
        @can('manage-videos')
            <a href="{{ route('admin.videos.index') }}" @class(['is-active' => request()->routeIs('admin.videos.*')])>ভিডিও</a>
        @endcan
        @can('manage-ads')
            <a href="{{ route('admin.ads.index') }}" @class(['is-active' => request()->routeIs('admin.ads.*')])>বিজ্ঞাপন</a>
        @endcan
        @can('manage-settings')
            <a href="{{ route('admin.photocard.edit') }}" @class(['is-active' => request()->routeIs('admin.photocard.*')])>ফটো কার্ড</a>
            <a href="{{ route('admin.fonts.index') }}" @class(['is-active' => request()->routeIs('admin.fonts.*')])>ফন্ট</a>
            <a href="{{ route('admin.settings.edit') }}" @class(['is-active' => request()->routeIs('admin.settings.*')])>সাইট সেটিংস</a>
            <a href="{{ route('admin.system') }}" @class(['is-active' => request()->routeIs('admin.system*')])>সিস্টেম</a>
        @endcan
        @can('manage-users')
            <span class="sidebar__label">অ্যাকাউন্ট</span>
            <a href="{{ route('admin.users.index') }}" @class(['is-active' => request()->routeIs('admin.users.*')])>স্টাফ</a>
        @endcan
        <a href="{{ route('admin.password.edit') }}" @class(['is-active' => request()->routeIs('admin.password.*')])>পাসওয়ার্ড</a>
        <a href="{{ route('home') }}" target="_blank" rel="noopener">সাইট দেখুন ↗</a>
    </nav>
    <div class="sidebar__user">
        <strong>{{ auth()->user()->name }}</strong>
        <small>{{ auth()->user()->role->label() }}</small>
        <form method="post" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit">লগআউট</button>
        </form>
    </div>
</aside>

<div class="content">
    @if (session('success'))
        <div class="alert alert--ok">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert--err">
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @yield('content')
</div>
<script src="{{ asset('js/photocard.js') }}?v={{ filemtime(public_path('js/photocard.js')) }}" defer></script>
<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
