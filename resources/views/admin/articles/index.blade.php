@extends('layouts.admin')
@section('title', 'সংবাদ')

@section('content')
    <div class="page-head">
        <h1>সংবাদ</h1>
        <a class="btn" href="{{ route('admin.articles.create') }}">+ নতুন সংবাদ</a>
    </div>

    <form class="filters" method="get">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="শিরোনাম খুঁজুন">
        <select name="status">
            <option value="">সব স্ট্যাটাস</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <select name="category">
            <option value="">সব বিভাগ</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((int) request('category') === $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        @include('partials.date-range', ['from' => request('from'), 'to' => request('to')])
        <button class="btn btn--ghost" type="submit">ফিল্টার</button>
        @if (request()->hasAny(['q', 'status', 'category', 'from', 'to']))<a class="btn btn--ghost" href="{{ route('admin.articles.index') }}">রিসেট</a>@endif
    </form>

    @php $isDesk = auth()->user()->isNewsDesk(); @endphp
    @if ($isDesk)
        <form method="post" action="{{ route('admin.articles.bulk') }}" id="bulk-form" class="bulkbar" hidden>
            @csrf
            <b data-bulk-count></b>
            <button class="btn btn--sm" name="action" value="publish">প্রকাশ করুন</button>
            <button class="btn btn--ghost btn--sm" name="action" value="draft">খসড়ায় নিন</button>
            <button class="btn btn--danger btn--sm" name="action" value="delete" data-confirm="বাছাই করা সংবাদগুলো মুছে ফেলবেন?">মুছুন</button>
        </form>
    @endif
    @include('admin.articles._table', ['rows' => $articles, 'bulk' => $isDesk])
    <x-admin.pager :paginator="$articles" />
@endsection
