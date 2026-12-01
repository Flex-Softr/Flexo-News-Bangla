@extends('layouts.admin')
@section('title', 'পেজ')

@section('content')
    <div class="page-head">
        <h1>পেজ</h1>
        <a class="btn" href="{{ route('admin.pages.create') }}">+ নতুন পেজ</a>
    </div>
    <p class="muted">আমাদের সম্পর্কে, গোপনীয়তা নীতি, শর্তাবলি ইত্যাদি স্থায়ী পেজ। "ফুটারে" টিক দিলে সাইটের নিচের লিংকে নিজে থেকেই আসবে। ক্রম বদলাতে ⠿ টানুন।</p>

    <div class="table-wrap">
    <table class="table table--sortable">
        <thead><tr><th></th><th>শিরোনাম</th><th>ঠিকানা</th><th>অবস্থা</th><th>ফুটারে</th><th></th></tr></thead>
        <tbody data-sortable data-url="{{ route('admin.reorder', 'pages') }}">
        @forelse ($pages as $page)
            <tr data-id="{{ $page->id }}">
                <td class="handle-cell"><x-admin.handle /></td>
                <td><strong>{{ $page->title }}</strong></td>
                <td class="muted">/page/{{ $page->slug }}</td>
                <td><span class="badge {{ $page->is_published ? 'badge--published' : 'badge--draft' }}">{{ $page->is_published ? 'প্রকাশিত' : 'লুকানো' }}</span></td>
                <td>@if ($page->show_in_footer)@svg('fas-check', 'i tick')@else<span class="muted">—</span>@endif</td>
                <td class="actions">
                    @if ($page->is_published)<a href="{{ $page->url }}" target="_blank" rel="noopener">দেখুন</a>@endif
                    <a href="{{ route('admin.pages.edit', $page) }}">সম্পাদনা</a>
                    <form method="post" action="{{ route('admin.pages.destroy', $page) }}" onsubmit="return confirm('মুছে ফেলবেন?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="link-danger">মুছুন</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">এখনও কোনো পেজ নেই।</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
@endsection
