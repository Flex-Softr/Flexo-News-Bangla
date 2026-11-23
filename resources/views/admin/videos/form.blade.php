@extends('layouts.admin')
@section('title', $video->exists ? 'ভিডিও সম্পাদনা' : 'নতুন ভিডিও')

@section('content')
    <h1>{{ $video->exists ? 'ভিডিও সম্পাদনা' : 'নতুন ভিডিও' }}</h1>
    <form method="post" enctype="multipart/form-data" class="form form--narrow"
          action="{{ $video->exists ? route('admin.videos.update', $video) : route('admin.videos.store') }}">
        @csrf
        @if ($video->exists) @method('PUT') @endif

        <label>শিরোনাম *
            <input type="text" name="title" value="{{ old('title', $video->title) }}" required maxlength="200">
        </label>
        <label>ভিডিও লিংক * (YouTube বা Facebook)
            <input type="url" name="video_url" value="{{ old('video_url', $video->video_url) }}" required placeholder="https://www.youtube.com/watch?v=...">
        </label>
        <label>থাম্বনেইল ছবি (YouTube-এর জন্য ঐচ্ছিক — ফাঁকা রাখলে YouTube-এর ছবি আসবে; Facebook-এর জন্য বাধ্যতামূলক)
            <input type="file" name="thumbnail" accept="image/jpeg,image/png,image/webp" data-preview="#thumb-preview">
        </label>
        @include('admin.partials.media-field', ['name' => 'thumbnail_media', 'file' => 'thumbnail'])
        @if ($video->thumb_url)
            <img id="thumb-preview" class="thumb" src="{{ $video->thumb_url }}" alt="" style="max-width:280px">
        @else
            <img id="thumb-preview" class="thumb" alt="" hidden style="max-width:280px">
        @endif
        <label>বিবরণ
            <textarea name="description" rows="4" maxlength="2000">{{ old('description', $video->description) }}</textarea>
        </label>
        <label>প্রকাশের সময়
            <input type="datetime-local" name="published_at" value="{{ old('published_at', $video->published_at?->format('Y-m-d\TH:i')) }}">
        </label>
        <label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $video->is_published))> প্রকাশিত</label>
        <label class="check"><input type="checkbox" name="show_on_home" value="1" @checked(old('show_on_home', $video->show_on_home))> হোমের ভিডিও সেকশনে দেখান</label>

        <button class="btn" type="submit">সংরক্ষণ</button>
        <a class="btn btn--ghost" href="{{ route('admin.videos.index') }}">বাতিল</a>
    </form>
@endsection
