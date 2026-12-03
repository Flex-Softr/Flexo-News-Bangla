{{-- The archive search form: date range + place (cascade) + category. Used in the sidebar and on /archive. --}}
@php
    $f = $f ?? [];
    $location = $location ?? null;
    $cats = app(\App\Services\HomepageService::class)->menu()->flatMap(fn ($c) => collect([$c])->merge($c->children));
@endphp
<form class="archive-form" action="{{ route('archive') }}" method="get">
    <input type="search" name="q" value="{{ $f['q'] ?? '' }}" maxlength="120" placeholder="শিরোনাম বা শব্দ লিখে খুঁজুন…" aria-label="শিরোনাম দিয়ে খুঁজুন" class="archive-form__q">
    <div class="archive-form__dates">
        <label>থেকে <input type="date" name="date_from" value="{{ $f['date_from'] ?? '' }}" max="{{ now()->format('Y-m-d') }}"></label>
        <label>পর্যন্ত <input type="date" name="date_to" value="{{ $f['date_to'] ?? '' }}" max="{{ now()->format('Y-m-d') }}"></label>
    </div>
    @if (\App\Models\Location::query()->active()->exists())
        <x-location-cascade name="location" :selected="$location" label="এলাকা" />
    @endif
    <select name="category" aria-label="বিভাগ">
        <option value="">— সব বিভাগ —</option>
        @foreach ($cats as $c)
            <option value="{{ $c->id }}" @selected((int) ($f['category'] ?? 0) === $c->id)>{{ $c->parent_id ? '— ' : '' }}{{ $c->name }}</option>
        @endforeach
    </select>
    <button class="archive-form__btn" type="submit">খুঁজুন</button>
</form>
