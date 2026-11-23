@extends('layouts.admin')
@section('title', 'ড্যাশবোর্ড')

@section('content')
    <h1>ড্যাশবোর্ড</h1>

    <div class="stats">
        <div class="stat"><b>{{ bn_digits($counts['published']) }}</b><span>প্রকাশিত</span></div>
        <div class="stat"><b>{{ bn_digits($counts['pending']) }}</b><span>রিভিউয়ের অপেক্ষায়</span></div>
        <div class="stat"><b>{{ bn_digits($counts['draft']) }}</b><span>খসড়া</span></div>
        <div class="stat"><b>{{ bn_digits($views) }}</b><span>মোট পাঠ</span></div>
    </div>

    @can('manage-categories')
        <div class="quick">
            <a href="{{ route('admin.articles.create') }}"><b>+ নতুন সংবাদ</b><span>সংবাদ লিখুন ও প্রকাশ করুন</span></a>
            <a href="{{ route('admin.videos.create') }}"><b>+ নতুন ভিডিও</b><span>সাফল্যের গল্পের ভিডিও যোগ করুন</span></a>
            <a href="{{ route('admin.home-layout.edit') }}"><b>হোম সাজান</b><span>ব্লকের ক্রম ও ডিজাইন</span></a>
            <a href="{{ route('admin.ads.index') }}"><b>বিজ্ঞাপন</b><span>ব্যানার ও শিডিউল</span></a>
            @can('manage-settings')
                <a href="{{ route('admin.settings.edit') }}"><b>সাইট সেটিংস</b><span>লোগো, রং, পেজিনেশন…</span></a>
            @endcan
        </div>
    @endcan

    @if ($pendingList->isNotEmpty())
        <h2>রিভিউয়ের অপেক্ষায়</h2>
        @include('admin.articles._table', ['rows' => $pendingList])
    @endif

    <h2>সাম্প্রতিক সংবাদ</h2>
    @include('admin.articles._table', ['rows' => $recent])
@endsection
