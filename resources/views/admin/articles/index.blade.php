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
        <button class="btn btn--ghost" type="submit">ফিল্টার</button>
    </form>

    @include('admin.articles._table', ['rows' => $articles])
    {{ $articles->links() }}
@endsection
