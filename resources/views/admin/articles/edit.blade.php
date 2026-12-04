@extends('layouts.admin')
@section('title', 'সংবাদ সম্পাদনা')

@section('content')
    <div class="page-head">
        <h1>সংবাদ সম্পাদনা</h1>
        <span>
            <a class="btn btn--ghost" href="{{ route('admin.articles.preview', $article) }}" target="_blank">প্রিভিউ</a>
            @if ($article->is_visible)
                <button type="button" class="btn btn--ghost" data-card-download @if ($article->cardIsStale()) data-card-auto @endif
                        data-card="{{ json_encode($article->cardData(true), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"><span data-label>ফটো কার্ড (JPG)</span></button>
                <a class="btn btn--ghost" href="{{ $article->url }}" target="_blank">সাইটে দেখুন</a>
                <button type="button" class="btn btn--ghost" data-copy="{{ $article->url }}">🔗 কপি লিংক</button>
            @endif
        </span>
    </div>

    <form method="post" action="{{ route('admin.articles.update', $article) }}" enctype="multipart/form-data" class="form">
        @csrf
        @method('PUT')
        @include('admin.articles._form')
    </form>

    @can('delete', $article)
        <form method="post" action="{{ route('admin.articles.destroy', $article) }}"
              onsubmit="return confirm('সংবাদটি মুছে ফেলতে চান?')" class="danger-zone">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn--danger">সংবাদ মুছুন</button>
        </form>
    @endcan
@endsection
