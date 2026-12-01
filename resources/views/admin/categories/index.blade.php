@extends('layouts.admin')
@section('title', 'বিভাগ ও মেনু')

@section('content')
    <div class="page-head">
        <h1>বিভাগ ও মেনু</h1>
        <a class="btn" href="{{ route('admin.categories.create') }}">+ নতুন বিভাগ</a>
    </div>
    <p class="muted">⠿ ধরে টেনে (বা ▲▼ চেপে) ক্রম বদলান — সাথে সাথে সেভ হয় এবং সাইটের মেনুতে কার্যকর হয়। সাব-বিভাগ সরাসরি প্যারেন্টের নিচে দেখায়।</p>

    <div class="table-wrap">
    <table class="table table--sortable">
        <thead><tr><th></th><th>নাম</th><th>হোম ডিজাইন</th><th>সংবাদ</th><th>মেনু</th><th>হোম</th><th></th></tr></thead>
        <tbody data-sortable data-url="{{ route('admin.reorder', 'categories') }}">
        @foreach ($rows as $category)
            <tr data-id="{{ $category->id }}">
                <td class="handle-cell"><x-admin.handle /></td>
                <td>
                    @if ($category->parent_id)<span class="indent">↳</span>@endif
                    <strong>{{ $category->name }}</strong>
                    <small class="muted">/{{ $category->slug }}</small>
                </td>
                <td class="muted">{{ $category->home_layout->label() }} · {{ bn_digits($category->home_limit) }}টি</td>
                <td>{{ bn_digits($category->articles_count) }}</td>
                <td>@if ($category->show_in_menu)@svg('fas-check', 'i tick')@else<span class=\"muted\">—</span>@endif</td>
                <td>@if ($category->show_on_home)@svg('fas-check', 'i tick')@else<span class=\"muted\">—</span>@endif</td>
                <td class="actions">
                    <a href="{{ route('admin.categories.edit', $category) }}">সম্পাদনা</a>
                    <form method="post" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('মুছে ফেলবেন?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="link-danger">মুছুন</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
@endsection
