@extends('layouts.admin')
@section('title', 'হেডার মেনু')

@section('content')
    <div class="page-head">
        <h1>হেডার মেনু</h1>
        <a class="btn btn--ghost" href="{{ route('home') }}" target="_blank" rel="noopener">সাইট দেখুন ↗</a>
    </div>

    <form method="post" action="{{ route('admin.menu.update') }}" id="menu-form" class="menu-builder"
          data-items='@json($items)' data-search="{{ route('admin.locations.search') }}">
        @csrf @method('PUT')
        <input type="hidden" name="tree" id="menu-tree">
        <template id="mb-icons">
            <i data-i="grip">@svg('fas-grip-vertical', 'i')</i><i data-i="up">@svg('fas-chevron-up', 'i')</i><i data-i="down">@svg('fas-chevron-down', 'i')</i>
            <i data-i="left">@svg('fas-outdent', 'i')</i><i data-i="right">@svg('fas-indent', 'i')</i><i data-i="x">@svg('fas-xmark', 'i')</i><i data-i="out">@svg('fas-arrow-up-right-from-square', 'i')</i>
        </template>

        <section class="box">
            <h2>মেনুর ধরন</h2>
            <label class="check"><input type="radio" name="menu_mode" value="auto" @checked($mode === 'auto')> <b>অটো:</b> বিভাগ ও সাব-বিভাগ থেকে নিজে তৈরি হয় (+ ভিডিও)। কিছু সাজাতে হয় না।</label>
            <label class="check"><input type="radio" name="menu_mode" value="custom" @checked($mode === 'custom')> <b>কাস্টম:</b> নিচের বিল্ডারে নিজে সাজান। বিভাগ, লোকেশন বা যেকোনো লিংক; মেনু → সাব-মেনু → নেস্টেড সাব-মেনু (৩ স্তর)।</label>
        </section>

        <div class="mb">
            <section class="box mb__add">
                <h2>যোগ করুন</h2>

                <h3>বিভাগ</h3>
                <div class="mb__cats">
                    @foreach ($categories as $c)
                        <button type="button" data-add-cat="{{ $c['id'] }}" data-name="{{ $c['name'] }}" style="padding-left:{{ .6 + $c['depth'] * 1 }}rem">+ {{ $c['name'] }}</button>
                    @endforeach
                </div>

                @if ($hasLocations)
                    <h3>লোকেশন</h3>
                    <input type="search" id="mb-loc" placeholder="লোকেশনের নাম লিখে খুঁজুন…" autocomplete="off">
                    <div class="mb__results" id="mb-loc-results"></div>
                @endif

                <h3>কাস্টম লিংক</h3>
                <input type="text" id="mb-link-label" placeholder="নাম (যেমন: যোগাযোগ)" maxlength="100">
                <input type="text" id="mb-link-url" placeholder="ঠিকানা (/about বা https://…)" maxlength="500">
                <button type="button" class="btn btn--ghost btn--sm" id="mb-add-link">+ লিংক যোগ করুন</button>
                <p class="hint">দ্রুত: <a href="#" data-quick="প্রচ্ছদ|/">প্রচ্ছদ</a> · <a href="#" data-quick="ভিডিও|/videos">ভিডিও</a> · <a href="#" data-quick="আর্কাইভ|/archive">আর্কাইভ</a></p>
            </section>

            <section class="box mb__tree">
                <h2>মেনুর কাঠামো <small class="muted" id="mb-count"></small></h2>
                <p class="hint">হ্যান্ডেল ধরে টেনে সাজান: আইটেমের <b>উপরের অর্ধেকে</b> ছাড়লে তার আগে, <b>নিচের অর্ধেকে</b> ছাড়লে তার ভেতরে (সাব-মেনু) বসবে। অথবা তীর বাটন (মোবাইলে সুবিধা): উপরে, নিচে, বাইরে আনা, সাব-মেনু করা।</p>
                <ol class="mb__list" id="mb-list"></ol>
                <p class="muted" id="mb-empty" hidden>এখনও কিছু নেই। বাঁ দিক থেকে যোগ করুন, অথবা অটো মেনুর কপি দিয়ে শুরু করুন।</p>
                @error('tree')<p class="error">{{ $message }}</p>@enderror
            </section>
        </div>

        <div class="savebar">
            <button class="btn" type="submit">সংরক্ষণ করুন</button>
            <button class="btn btn--ghost" type="submit" form="menu-seed" data-confirm="বর্তমান কাস্টম মেনু মুছে অটো মেনুর কপি বসবে। চালিয়ে যাবেন?">অটো মেনুর কপি দিয়ে শুরু করুন</button>
        </div>
    </form>
    <form method="post" action="{{ route('admin.menu.seed') }}" id="menu-seed">@csrf</form>
@endsection

@push('scripts')
<script src="{{ asset('js/menu-builder.js') }}?v={{ filemtime(public_path('js/menu-builder.js')) }}"></script>
@endpush
