@extends('layouts.site')

@section('content')
    <div class="layout">
        <article class="layout__main story">
            <nav class="breadcrumb" aria-label="breadcrumb"><a href="{{ route('home') }}">প্রচ্ছদ</a></nav>
            <h1 class="story__title">{{ $page->title }}</h1>
            <div class="story__body">{!! $page->body !!}</div>
        </article>
        <aside class="layout__side">
            @include('partials.sidebar', ['mostRead' => $mostRead])
        </aside>
    </div>
@endsection
