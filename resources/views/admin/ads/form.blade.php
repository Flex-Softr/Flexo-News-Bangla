@extends('layouts.admin')
@section('title', $ad->exists ? 'বিজ্ঞাপন সম্পাদনা' : 'নতুন বিজ্ঞাপন')

@section('content')
    @php($type = old('type', $ad->type))
    <h1>{{ $ad->exists ? 'বিজ্ঞাপন সম্পাদনা' : 'নতুন বিজ্ঞাপন' }}</h1>
    <form method="post" enctype="multipart/form-data" class="form form--narrow" data-ad-form
          action="{{ $ad->exists ? route('admin.ads.update', $ad) : route('admin.ads.store') }}">
        @csrf
        @if ($ad->exists) @method('PUT') @endif

        <label>নাম (শুধু আপনাদের জন্য) *
            <input type="text" name="title" value="{{ old('title', $ad->title) }}" required maxlength="120">
        </label>
        <label>কোথায় দেখাবে *
            <select name="slot">
                @foreach (\App\Enums\AdSlot::options() as $value => $label)
                    <option value="{{ $value }}" @selected(old('slot', $ad->slot?->value ?? $ad->slot) == $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>ধরন
            <select name="type" data-ad-type>
                <option value="image" @selected($type === 'image')>ব্যানার ছবি + লিংক</option>
                @if (auth()->user()->isAdmin())
                    <option value="code" @selected($type === 'code')>কোড (AdSense / HTML) — শুধু অ্যাডমিন</option>
                @endif
            </select>
        </label>

        <div data-ad-image>
            <label>ব্যানার ছবি
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="#ad-preview">
            </label>
            @include('admin.partials.media-field', ['name' => 'image_media', 'file' => 'image'])
            <img id="ad-preview" class="thumb" @if ($ad->image_url) src="{{ $ad->image_url }}" @else hidden @endif alt="" style="max-width:100%">
            <label>ক্লিক করলে যে লিংকে যাবে
                <input type="url" name="link_url" value="{{ old('link_url', $ad->link_url) }}" placeholder="https://">
            </label>
            <label class="check"><input type="checkbox" name="new_tab" value="1" @checked(old('new_tab', $ad->new_tab))> নতুন ট্যাবে খুলুন</label>
        </div>

        <div data-ad-code hidden>
            <label>বিজ্ঞাপনের কোড
                <textarea name="code" rows="6" spellcheck="false" style="font-family:monospace">{{ old('code', $ad->code) }}</textarea>
            </label>
        </div>

        <div class="box">
            <strong>সময়সূচি (ঐচ্ছিক)</strong>
            <label>শুরু <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $ad->starts_at?->format('Y-m-d\TH:i')) }}"></label>
            <label>শেষ <input type="datetime-local" name="ends_at" value="{{ old('ends_at', $ad->ends_at?->format('Y-m-d\TH:i')) }}"></label>
        </div>
        <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $ad->is_active))> সক্রিয়</label>

        <button class="btn" type="submit">সংরক্ষণ</button>
        <a class="btn btn--ghost" href="{{ route('admin.ads.index') }}">বাতিল</a>
    </form>
@endsection
