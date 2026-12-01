@extends('layouts.admin')
@section('title', 'সাইট সেটিংস')

@section('content')
    <div class="page-head">
        <h1>সাইট সেটিংস</h1>
        <nav class="jump">
            @foreach ($groups as $key => $label)<a href="#{{ $key }}">{{ $label }}</a>@endforeach
        </nav>
    </div>

    <form method="post" enctype="multipart/form-data" class="form settings">
        @csrf @method('PUT')

        @foreach ($groups as $groupKey => $groupLabel)
            <section class="box" id="{{ $groupKey }}">
                <h2>{{ $groupLabel }}</h2>
                <div class="settings__grid">
                @foreach (collect($fields)->where('group', $groupKey)->reject(fn ($f) => $f['hidden'] ?? false) as $key => $field)
                    @php($current = setting($key))
                    <div class="settings__item settings__item--{{ $field['type'] }}">
                    @switch($field['type'])
                        @case('toggle')
                            <label class="check"><input type="checkbox" name="{{ $key }}" value="1" @checked(old($key, $current))> {{ $field['label'] }}</label>
                            @break
                        @case('textarea')
                            <label>{{ $field['label'] }}<textarea name="{{ $key }}" rows="3" maxlength="{{ $field['max'] ?? 500 }}">{{ old($key, $current) }}</textarea></label>
                            @break
                        @case('color')
                            <label>{{ $field['label'] }}<input type="color" class="color-input" name="{{ $key }}" value="{{ old($key, $current) }}"></label>
                            @break
                        @case('number')
                            <label>{{ $field['label'] }}<input type="number" name="{{ $key }}" min="{{ $field['min'] ?? 0 }}" max="{{ $field['max'] ?? 1000 }}" value="{{ old($key, $current) }}"></label>
                            @break
                        @case('select')
                            <label>{{ $field['label'] }}
                                <select name="{{ $key }}">
                                    @foreach ($field['options'] as $value => $label)
                                        <option value="{{ $value }}" @selected((string) old($key, $current) === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            @break
                        @case('font')
                            <label>{{ $field['label'] }}
                                <select name="{{ $key }}" data-font-select>
                                    @foreach (app(\App\Services\FontService::class)->grouped() as $kind => $opts)
                                        <optgroup label="{{ $kind }}">
                                            @foreach ($opts as $value => $label)
                                                <option value="{{ $value }}" data-family="{{ app(\App\Services\FontService::class)->family($value) }}" @selected((string) old($key, $current) === (string) $value)>{{ $label }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                            </label>
                            <p class="font-sample" data-font-sample>বাংলাদেশের সফল মানুষের গল্প — ০১২৩৪৫৬৭৮৯</p>
                            @break
                        @case('image')
                            <div class="image-field">
                                <label>{{ $field['label'] }}
                                    <input type="file" name="{{ $key }}" accept="image/png,image/jpeg,image/webp" data-preview="#prev-{{ $key }}">
                                </label>
                                @include('admin.partials.media-field', ['name' => $key.'_media', 'file' => $key])
                                <img id="prev-{{ $key }}" class="image-field__preview" @if ($current) src="{{ upload_url($current) }}" @else hidden @endif alt="">
                                @if ($current)
                                    <label class="check"><input type="checkbox" name="remove_{{ $key }}" value="1"> বর্তমান ছবি সরান</label>
                                @endif
                            </div>
                            @break
                        @case('secret')
                            <label>{{ $field['label'] }}<input type="password" name="{{ $key }}" autocomplete="new-password" maxlength="{{ $field['max'] ?? 255 }}" placeholder="{{ $current ? '✓ সেট করা আছে (বদলাতে নতুন কী লিখুন)' : '' }}"></label>
                            @break
                        @default
                            <label>{{ $field['label'] }}<input type="text" name="{{ $key }}" value="{{ old($key, $current) }}" maxlength="{{ $field['max'] ?? 255 }}"></label>
                    @endswitch
                    @if (! empty($field['help']))<small class="hint">{{ $field['help'] }}</small>@endif
                    </div>
                @endforeach
                </div>
            </section>
        @endforeach

        <div class="savebar"><button class="btn" type="submit">সব সংরক্ষণ করুন</button></div>
    </form>
@endsection
