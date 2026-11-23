<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'অ্যাডমিন') | {{ config('portal.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    @stack('head')
</head>
<body class="admin">
<aside class="sidebar">
    <a class="sidebar__brand" href="{{ route('admin.dashboard') }}">{{ config('portal.name') }}</a>
    <nav>
        <a href="{{ route('admin.dashboard') }}" @class(['is-active' => request()->routeIs('admin.dashboard')])>ড্যাশবোর্ড</a>
        <a href="{{ route('admin.articles.index') }}" @class(['is-active' => request()->routeIs('admin.articles.index', 'admin.articles.edit')])>সংবাদ</a>
        <a href="{{ route('admin.articles.create') }}" @class(['is-active' => request()->routeIs('admin.articles.create')])>+ নতুন সংবাদ</a>
        @can('manage-categories')
            <a href="{{ route('admin.categories.index') }}" @class(['is-active' => request()->routeIs('admin.categories.*')])>বিভাগ</a>
        @endcan
        @can('manage-users')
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
@stack('scripts')
</body>
</html>
