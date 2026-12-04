@extends('layouts.admin')
@section('title', 'সাইডবার')

@section('content')
    <div class="page-head">
        <h1>সাইডবার (পাশের কলাম)</h1>
        <a class="btn btn--ghost" href="{{ route('home') }}" target="_blank" rel="noopener">সাইট দেখুন ↗</a>
    </div>
    <p class="muted">
        ⠿ টেনে বা ▲▼ দিয়ে উইজেটের ক্রম ঠিক করুন, "দেখান" টিক দিয়ে অন/অফ করুন, তারপর <b>সংরক্ষণ</b> চাপুন।
        বিজ্ঞাপন ছবি/কোড <a href="{{ route('admin.ads.index') }}">বিজ্ঞাপন</a> পেজ থেকে দেবেন।
    </p>

    <form method="post" action="{{ route('admin.sidebar.update') }}">
        @csrf @method('PUT')

        <section class="box">
            <h2>উইজেট</h2>
            <div class="table-wrap">
            <table class="table table--sortable">
                <thead><tr><th></th><th>উইজেট</th><th>দেখান</th></tr></thead>
                <tbody data-sortable>
                @foreach ($widgets as $w)
                    <tr data-id="{{ $w['key'] }}">
                        <td class="handle-cell"><x-admin.handle /></td>
                        <td><strong>{{ $defs[$w['key']][0] }}</strong><div class="muted">{{ $defs[$w['key']][1] }}</div></td>
                        <td><input type="hidden" name="order[]" value="{{ $w['key'] }}"><input type="checkbox" name="on[{{ $w['key'] }}]" value="1" @checked($w['on'])></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            </div>
        </section>

        <section class="box">
            <h2>কোন পেজে সাইডবার থাকবে</h2>
            <p class="hint">টিক তুলে দিলে ওই ধরনের পেজে সাইডবার থাকবে না, লেখা পুরো প্রস্থে দেখাবে।</p>
            <div class="theme__checks">
                @foreach ($pages as $key => $label)
                    <label class="check"><input type="checkbox" name="page_{{ $key }}" value="1" @checked(\App\Support\Sidebar::on($key))> {{ $label }}</label>
                @endforeach
            </div>
            <div class="settings__grid">
                <label>সাইডবার কোন পাশে
                    <select name="position">
                        <option value="right" @selected(setting('sidebar_position') !== 'left')>ডান পাশে</option>
                        <option value="left" @selected(setting('sidebar_position') === 'left')>বাম পাশে</option>
                    </select>
                </label>
            </div>
        </section>

        <button class="btn" type="submit">সংরক্ষণ</button>
    </form>
@endsection
