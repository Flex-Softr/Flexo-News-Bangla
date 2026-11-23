@extends('layouts.admin')
@section('title', 'হোম সাজান')

@section('content')
    <div class="page-head">
        <h1>হোম পেজ সাজান</h1>
        <a class="btn btn--ghost" href="{{ route('home') }}" target="_blank" rel="noopener">হোম দেখুন ↗</a>
    </div>
    <p class="muted">
        প্রতিটি বিভাগ হোম পেজে একটি ব্লক। ⠿ টেনে বা ▲▼ দিয়ে উপর-নিচ করুন, ডিজাইন ও সংবাদ সংখ্যা ঠিক করুন, তারপর <b>সংরক্ষণ</b> চাপুন।
        ভিডিও সেকশন ও বিজ্ঞাপনের অবস্থান <a href="{{ route('admin.settings.edit') }}#layout">সাইট সেটিংস → হোম পেজ</a> থেকে বদলাবেন।
    </p>

    <form method="post" action="{{ route('admin.home-layout.update') }}">
        @csrf @method('PUT')
        <div class="table-wrap">
        <table class="table table--sortable">
            <thead><tr><th></th><th>বিভাগ</th><th>দেখান</th><th>ডিজাইন</th><th>সংবাদ</th><th>রং</th></tr></thead>
            <tbody data-sortable>
            @foreach ($blocks as $block)
                <tr data-id="{{ $block->id }}">
                    <td class="handle-cell"><x-admin.handle /></td>
                    <td><strong>{{ $block->name }}</strong></td>
                    <td><input type="checkbox" name="blocks[{{ $block->id }}][show]" value="1" @checked($block->show_on_home)></td>
                    <td>
                        <select name="blocks[{{ $block->id }}][layout]">
                            @foreach ($layouts as $value => $label)
                                <option value="{{ $value }}" @selected($block->home_layout->value === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="number" name="blocks[{{ $block->id }}][limit]" min="1" max="12" value="{{ $block->home_limit }}" style="width:70px"></td>
                    <td><input type="color" name="blocks[{{ $block->id }}][color]" value="{{ $block->color ?: setting('color_primary') }}" class="color-input"></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        <p><button class="btn" type="submit">সংরক্ষণ</button></p>
    </form>
@endsection
