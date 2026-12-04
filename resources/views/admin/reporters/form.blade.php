@extends('layouts.admin')
@section('title', $reporter->exists ? 'প্রতিনিধি সম্পাদনা' : 'নতুন প্রতিনিধি')

@section('content')
    <h1>{{ $reporter->exists ? 'প্রতিনিধি সম্পাদনা' : 'নতুন প্রতিনিধি' }}</h1>
    <form method="post" class="form form--narrow" enctype="multipart/form-data"
          action="{{ $reporter->exists ? route('admin.reporters.update', $reporter) : route('admin.reporters.store') }}">
        @csrf
        @if ($reporter->exists) @method('PUT') @endif

        <label>নাম *
            <input type="text" name="name" value="{{ old('name', $reporter->name) }}" required maxlength="120">
        </label>
        <label>পদবি (যেমন: নিজস্ব প্রতিনিধি, চাঁদপুর)
            <input type="text" name="designation" value="{{ old('designation', $reporter->designation) }}" maxlength="160">
        </label>
        <div class="avatar-field">
            <span class="avatar-field__pic">@if ($reporter->avatar_url)<img src="{{ $reporter->avatar_url }}" alt="">@else{{ mb_substr($reporter->name ?: '?', 0, 1) }}@endif</span>
            <div>
                <label>ছবি — JPG/PNG/WebP, চৌকো ছবি ভালো
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
                </label>
                @if ($reporter->avatar_url)<label class="check"><input type="checkbox" name="remove_photo" value="1"> ছবি মুছে ফেলুন</label>@endif
            </div>
        </div>
        <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $reporter->is_active))> সক্রিয় (সংবাদ লেখার তালিকায় আসবে)</label>

        <button class="btn" type="submit">সংরক্ষণ</button>
        <a class="btn btn--ghost" href="{{ route('admin.reporters.index') }}">বাতিল</a>
    </form>
@endsection
