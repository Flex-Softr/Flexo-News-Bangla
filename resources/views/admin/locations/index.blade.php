@extends('layouts.admin')
@section('title', 'লোকেশন')

@section('content')
    <div class="page-head">
        <h1>লোকেশন</h1>
        <div class="page-head__actions">
            <a class="btn btn--ghost" href="{{ route('admin.locations.import') }}">CSV ইম্পোর্ট / এক্সপোর্ট</a>
        </div>
    </div>

    @if ($total === 0)
        <section class="box locs-empty">
            <h2>শুরু করুন</h2>
            <p>এখনও কোনো লোকেশন নেই। দুইভাবে শুরু করতে পারেন:</p>
            <form method="post" action="{{ route('admin.locations.import.defaults') }}" style="display:inline">
                @csrf
                <button class="btn" type="submit">বাংলাদেশের ৮ বিভাগ ও ৬৪ জেলা যোগ করুন</button>
            </form>
            <a class="btn btn--ghost" href="{{ route('admin.locations.import') }}">নিজের CSV ফাইল থেকে ইম্পোর্ট করুন</a>
            <p class="hint">অথবা নিচের ঘরে হাতে নাম লিখে যোগ করুন। উপজেলা, ইউনিয়ন, ওয়ার্ড CSV দিয়ে একসাথে ঢোকানো যায় (নির্দেশনা ইম্পোর্ট পেজে)।</p>
        </section>
    @endif

    {{-- where am I: Bangladesh > খুলনা > খুলনা --}}
    <nav class="locs-trail" aria-label="অবস্থান">
        <a href="{{ route('admin.locations.index') }}" @class(['is-current' => ! $parent])>সবার উপরের স্তর</a>
        @foreach ($trail as $t)
            <span>›</span>
            <a href="{{ route('admin.locations.index', ['parent' => $t->id]) }}" @class(['is-current' => $loop->last])>{{ $t->name }}</a>
        @endforeach
    </nav>

    <h2 class="locs-title">
        @if ($parent) {{ $parent->name }}-এর নিচের {{ $childLevel }}সমূহ @else {{ $childLevel }}সমূহ @endif
        <small class="muted">({{ bn_digits($children->count()) }}টি)</small>
    </h2>

    @if ($children->isNotEmpty())
        <div class="table-wrap">
        <table class="table table--sortable">
            <thead><tr><th></th><th>নাম</th><th>নিচের স্তর</th><th>সংবাদ</th><th>সাইটে</th><th></th></tr></thead>
            <tbody data-sortable data-url="{{ route('admin.reorder', 'locations') }}">
            @foreach ($children as $loc)
                <tr data-id="{{ $loc->id }}">
                    <td class="handle-cell"><x-admin.handle /></td>
                    <td>
                        <form method="post" action="{{ route('admin.locations.update', $loc) }}" class="locs-edit" id="loc-{{ $loc->id }}">
                            @csrf @method('PUT')
                            <input type="text" name="name" value="{{ $loc->name }}" maxlength="120" aria-label="নাম">
                            <label class="check"><input type="checkbox" name="is_active" value="1" @checked($loc->is_active)> সক্রিয়</label>
                            <button class="btn btn--ghost btn--sm" type="submit">সেভ</button>
                        </form>
                    </td>
                    <td><a href="{{ route('admin.locations.index', ['parent' => $loc->id]) }}">{{ bn_digits($loc->children_count) }}টি ›</a></td>
                    <td>{{ bn_digits($loc->articles_count) }}</td>
                    <td><a href="{{ $loc->url }}" target="_blank" rel="noopener">দেখুন ↗</a></td>
                    <td class="actions">
                        <form method="post" action="{{ route('admin.locations.destroy', $loc) }}"
                              data-confirm="{{ $loc->name }} ও এর নিচের সব লোকেশন মুছে ফেলবেন? সংবাদ মুছবে না।">
                            @csrf @method('DELETE')
                            <button type="submit" class="link-danger">মুছুন</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
    @else
        <p class="muted">এই স্তরে এখনও কিছু নেই।</p>
    @endif

    <section class="box">
        <h2>নতুন {{ $childLevel }} যোগ করুন{{ $parent ? ' ('.$parent->name.'-এর নিচে)' : '' }}</h2>
        <form method="post" action="{{ route('admin.locations.store') }}" class="form">
            @csrf
            <input type="hidden" name="parent_id" value="{{ $parent?->id }}">
            <label>নাম (একাধিক হলে প্রতি লাইনে একটি)
                <textarea name="names" rows="3" required placeholder="যেমন:&#10;দাকোপ&#10;ডুমুরিয়া">{{ old('names') }}</textarea>
            </label>
            @error('names')<p class="error">{{ $message }}</p>@enderror
            <button class="btn" type="submit">যোগ করুন</button>
        </form>
    </section>

    <section class="box">
        <h2>সেটিংস</h2>
        <form action="{{ route('admin.locations.settings') }}" class="form" method="post">
            @csrf @method('PUT')
            <label>স্তরের নাম (কমা দিয়ে, উপর থেকে নিচে)
                <input type="text" name="location_levels" value="{{ old('location_levels', setting('location_levels')) }}" maxlength="200">
                <small class="hint">যেমন: বিভাগ,জেলা,উপজেলা,ইউনিয়ন,ওয়ার্ড — শুধু পাতায় নাম দেখানোর জন্য; যত স্তর খুশি (সর্বোচ্চ ৭) ব্যবহার করা যায়।</small>
            </label>
            <label class="check"><input type="checkbox" name="locations_required" value="1" @checked(setting('locations_required'))> সংবাদ লেখার সময় লোকেশন বাছা বাধ্যতামূলক</label>
            <button class="btn btn--ghost" type="submit">সংরক্ষণ</button>
        </form>
    </section>
@endsection
