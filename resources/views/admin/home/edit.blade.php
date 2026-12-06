@extends('layouts.admin')
@section('title', 'হোম সাজান')

@section('content')
    <div class="page-head">
        <h1>হোম পেজ সাজান</h1>
        <a class="btn btn--ghost" href="{{ route('home') }}" target="_blank" rel="noopener">হোম দেখুন ↗</a>
    </div>
    <p class="muted">
        হোম পেজে প্রতিটি মূল বিভাগ একটি ব্লক (উপ-বিভাগের সংবাদ মূল বিভাগের ব্লকেই আসে)। <b>দেখান</b> টিক দিলে ব্লকটি হোমে আসে। ⠿ টেনে উপর-নিচ করুন (ওপরেরটা হোমে আগে), ডিজাইন ও সংবাদ সংখ্যা ঠিক করুন, তারপর <b>সংরক্ষণ</b> চাপুন।
        ভিডিও সেকশন ও বিজ্ঞাপনের অবস্থান <a href="{{ route('admin.settings.edit') }}#layout">সাইট সেটিংস → হোম পেজ</a> থেকে বদলাবেন।
    </p>

    <form method="post" action="{{ route('admin.home-layout.update') }}">
        @csrf @method('PUT')
        <details class="box"><summary><b>ডিজাইনগুলো কেমন দেখায়?</b></summary>
            <div class="homelegend">
                <figure><div class="hl hl--side"><i></i><span></span></div><figcaption>বড় লিড + পাশে তালিকা</figcaption></figure>
                <figure><div class="hl hl--cards"><i></i><span></span></div><figcaption>বড় লিড + ৪টি কার্ড</figcaption></figure>
                <figure><div class="hl hl--grid"><i></i><i></i><i></i><i></i></div><figcaption>এক সারিতে সমান কার্ড</figcaption></figure>
                <figure><div class="hl hl--compact"><i></i><i></i><i></i></div><figcaption>ছোট কলাম (৩টি পাশাপাশি)</figcaption></figure>
            </div>
        </details>
        <div class="table-wrap">
        <table class="table table--sortable">
            <thead><tr><th></th><th>বিভাগ</th><th>দেখান</th><th>ডিজাইন</th><th>সংবাদ</th><th>রং</th></tr></thead>
            <tbody data-sortable>
            @foreach ($blocks as $block)
                <tr data-id="{{ $block->id }}">
                    <td class="handle-cell"><x-admin.handle /></td>
                    <td>
                        @if ($block->parent)<small class="muted">{{ $block->parent->name }} ›</small> @endif<strong>{{ $block->name }}</strong>
                        @if (($subCount[$block->id] ?? 0) > 0)<br><small class="muted">উপ-বিভাগ {{ bn_digits($subCount[$block->id]) }}টি সহ</small>@endif
                    </td>
                    <td><input type="checkbox" name="blocks[{{ $block->id }}][show]" value="1" @checked($block->show_on_home)></td>
                    <td>
                        <select name="blocks[{{ $block->id }}][layout]">
                            @foreach ($layouts as $value => $label)
                                <option value="{{ $value }}" @selected($block->home_layout->value === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="number" name="blocks[{{ $block->id }}][limit]" min="1" max="12" value="{{ $block->home_limit }}" style="width:70px"></td>
                    <td><input type="color" name="blocks[{{ $block->id }}][color]" value="{{ $block->color ?: setting('color_primary') }}" class="color-input" title="সাইটের মূল রঙ থাকলে থিমের রঙের সাথে বদলায়"></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>

        <section class="box">
            <h2>এলাকা অনুযায়ী খবর (হোম সেকশন)</h2>
            <p class="hint">হোমে একটি সেকশন, যেখানে পাঠক বিভাগ/জেলা বেছে সেই এলাকার খবর দেখে। লোকেশন যোগ করা না থাকলে সেকশনটি দেখায় না। লোকেশন বানান: <a href="{{ route('admin.locations.index') }}">কনটেন্ট → লোকেশন</a>।</p>
            <div class="theme__checks">
                <label class="check"><input type="checkbox" name="home_loc_enabled" value="1" @checked(old('home_loc_enabled', setting('home_loc_enabled')))> হোমে এই সেকশন দেখান</label>
            </div>
            <div class="settings__grid">
                <label>সেকশনের নাম
                    <input type="text" name="home_loc_title" maxlength="60" value="{{ old('home_loc_title', setting('home_loc_title')) }}">
                </label>
                <label>ধরন
                    <select name="home_loc_style">
                        <option value="tabs" @selected(old('home_loc_style', setting('home_loc_style')) === 'tabs')>ট্যাব (বিভাগের নামে ট্যাব, নিচে জেলার চিপ)</option>
                        <option value="filter" @selected(old('home_loc_style', setting('home_loc_style')) === 'filter')>ফিল্টার (ড্রপডাউন)</option>
                    </select>
                </label>
                <label>কোথা থেকে শুরু
                    <select name="home_loc_root">
                        <option value="0">সবার উপরের স্তর (যেমন সব বিভাগ)</option>
                        @foreach ($locOptions as $id => $label)
                            <option value="{{ $id }}" @selected((int) old('home_loc_root', setting('home_loc_root')) === $id)>{{ $label }} -এর নিচের স্তর</option>
                        @endforeach
                    </select>
                </label>
                <label>কয়টি ব্লকের পরে বসবে (০ = সবার উপরে)
                    <input type="number" name="home_loc_after" min="0" max="50" value="{{ old('home_loc_after', setting('home_loc_after')) }}">
                </label>
                <label>প্রতিবার কয়টি সংবাদ
                    <input type="number" name="home_loc_limit" min="3" max="12" value="{{ old('home_loc_limit', setting('home_loc_limit')) }}">
                </label>
            </div>
        </section>
        <p><button class="btn" type="submit">সংরক্ষণ</button></p>
    </form>
@endsection
