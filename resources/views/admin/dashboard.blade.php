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

    @if ($pendingList->isNotEmpty())
        <h2>রিভিউয়ের অপেক্ষায়</h2>
        @include('admin.articles._table', ['rows' => $pendingList])
    @endif

    <h2>সাম্প্রতিক সংবাদ</h2>
    @include('admin.articles._table', ['rows' => $recent])
@endsection
