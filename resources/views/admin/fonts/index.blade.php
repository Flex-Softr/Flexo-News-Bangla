@extends('layouts.admin')
@section('title', 'ফন্ট')

@section('content')
    <div class="page-head"><h1>ফন্ট</h1>
        <a class="btn btn--ghost" href="{{ route('admin.settings.edit') }}#fonts">ফন্ট সিলেক্ট করুন →</a></div>

    <section class="box">
        <h2>নতুন ফন্ট আপলোড</h2>
        <p class="hint">যেকোনো ফন্ট (যেমন লি স্বাধীনতা, ক্লায়েন্টের নিজস্ব ফন্ট) .woff2 / .woff / .ttf / .otf ফাইল দিন। সার্ভারে থাকে, তাই ভিজিটরের ডিভাইসে ফন্ট না থাকলেও ঠিকঠাক দেখায়। ফন্টের লাইসেন্স ওয়েবে ব্যবহারের অনুমতি দেয় কিনা নিশ্চিত হয়ে নিন।</p>
        <form method="post" action="{{ route('admin.fonts.store') }}" enctype="multipart/form-data" class="form">
            @csrf
            <label>ফন্টের নাম<input type="text" name="name" maxlength="60" required value="{{ old('name') }}"></label>
            <label>ফন্ট ফাইল (সর্বোচ্চ ৪ MB)<input type="file" name="file" accept=".woff2,.woff,.ttf,.otf" required></label>
            <button class="btn" type="submit">আপলোড করুন</button>
        </form>
    </section>

    @if ($custom->isNotEmpty())
        <section class="box">
            <h2>আপনার আপলোড করা ফন্ট</h2>
            @foreach ($custom as $c)
                <div class="fontcard" style="margin-bottom:.6rem;display:flex;justify-content:space-between;gap:1rem;align-items:center">
                    <div><strong>{{ $c->name }}</strong><p style="font-family:'{{ $c->family() }}'">বাংলাদেশের সফল মানুষের গল্প ০১২৩</p></div>
                    <form method="post" action="{{ route('admin.fonts.destroy', $c) }}" onsubmit="return confirm('ফন্টটি মুছবেন?')">@csrf @method('DELETE')<button class="btn btn--danger" type="submit">মুছুন</button></form>
                </div>
            @endforeach
        </section>
    @endif

    <section class="box">
        <h2>বিল্ট-ইন ফন্ট ({{ count(config('fonts.families')) }}টি)</h2>
        <div class="fontgrid">
            @foreach ($fonts as $f)
                @continue($f['custom'])
                <div class="fontcard"><strong>{{ $f['label'] }}</strong> <small>{{ $f['family'] }}</small>
                    <p style="font-family:'{{ $f['family'] }}','Noto Sans Bengali'">সফল মানুষের অনুপ্রেরণার গল্প ০১২৩৪৫</p></div>
            @endforeach
        </div>
    </section>
@endsection
