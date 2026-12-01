@extends('layouts.admin')
@section('title', $page->exists ? 'পেজ সম্পাদনা' : 'নতুন পেজ')

@section('content')
    <h1>{{ $page->exists ? 'পেজ সম্পাদনা' : 'নতুন পেজ' }}</h1>
    <form method="post" class="form"
          action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}">
        @csrf
        @if ($page->exists) @method('PUT') @endif

        <label>শিরোনাম *
            <input type="text" name="title" value="{{ old('title', $page->title) }}" required maxlength="200">
        </label>
        <label>ঠিকানা (ফাঁকা রাখলে শিরোনাম থেকে হবে) — সাইটে দেখাবে /page/<em>ঠিকানা</em>
            <input type="text" name="slug" value="{{ old('slug', $page->slug) }}" maxlength="120">
        </label>

        @include('admin.partials.editor', ['value' => $page->body])

        <label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $page->is_published))> প্রকাশিত</label>
        <label class="check"><input type="checkbox" name="show_in_footer" value="1" @checked(old('show_in_footer', $page->show_in_footer))> সাইটের ফুটারে লিংক দেখান</label>

        <button class="btn" type="submit">সংরক্ষণ</button>
        <a class="btn btn--ghost" href="{{ route('admin.pages.index') }}">বাতিল</a>
    </form>
@endsection
