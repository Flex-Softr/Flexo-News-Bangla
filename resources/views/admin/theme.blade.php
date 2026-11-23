@extends('layouts.admin')
@section('title', 'থিম ও হেডার')

@php
    $val = fn (string $k) => old($k, setting($k));
    $desc = [
        'classic' => 'লোগো, মাঝখানে ব্যানার বিজ্ঞাপন, ডানে তারিখ; নিচে সাদা মেনু বার।',
        'centered' => 'লোগো মাঝখানে (পত্রিকার মতো), দুই পাশে তারিখ ও সোশ্যাল; মেনু মাঝখানে।',
        'compact' => 'এক লাইনের ছোট হেডার: লোগো ও মেনু একসাথে। দ্রুত ও মোবাইল-বান্ধব।',
        'dark' => 'কালো হেডার ও গাঢ় মেনু বার। সাদা/হালকা লোগো দিলে সবচেয়ে ভালো দেখায়।',
        'brand' => 'সাদা হেডারের নিচে পুরো প্রধান রঙের (ব্র্যান্ড) মেনু বার।',
        'magazine' => 'উপরে সরু কালো স্ট্রিপে তারিখ ও সোশ্যাল; তারপর লোগো, নিচে রঙিন দাগসহ মেনু।',
    ];
    $toggles = [
        'header_sticky' => 'স্ক্রল করলে মেনু উপরে আটকে থাকবে',
        'header_show_ad' => 'হেডারে ব্যানার বিজ্ঞাপন (বিজ্ঞাপন → "হেডার ব্যানার" জায়গা)',
        'header_show_date' => 'আজকের তারিখ',
        'header_show_tagline' => 'ট্যাগলাইন',
        'header_show_social' => 'সোশ্যাল আইকন (লিংক সেটিংস → যোগাযোগ থেকে)',
        'header_show_search' => 'সার্চ বাটন',
        'header_show_home' => 'হোম আইকন',
    ];
    $own = ['theme_header_bg' => ['হেডারের ব্যাকগ্রাউন্ড', '#ffffff'], 'theme_header_text' => ['হেডারের লেখা', '#111418'],
            'theme_nav_bg' => ['মেনু বারের ব্যাকগ্রাউন্ড', '#ffffff'], 'theme_nav_text' => ['মেনুর লেখা', '#111418']];
@endphp

@section('content')
    <div class="page-head">
        <h1>থিম ও হেডার</h1>
        <a class="btn btn--ghost" href="{{ url('/') }}" target="_blank" rel="noopener">সাইট দেখুন ↗</a>
    </div>

    <form method="post" action="{{ route('admin.theme.update') }}" class="form theme" id="theme-form"
          style="--brand:{{ $val('color_primary') }}">
        @csrf @method('PUT')

        <section class="box">
            <h2>১. হেডারের ডিজাইন বেছে নিন</h2>
            <p class="hint">সংরক্ষণ করলেই পুরো সাইটে নতুন হেডার চলে যাবে। রং ও অপশন নিচে বদলানো যায়।</p>
            <div class="hdrgrid">
                @foreach ($styles as $key => $label)
                    <label class="hdropt">
                        <input type="radio" name="header_style" value="{{ $key }}" @checked($val('header_style') === $key)>
                        <span class="tp tp--{{ $key }}" aria-hidden="true">
                            @if ($key === 'magazine')<i class="tp__strip"></i>@endif
                            @if ($key !== 'compact')
                                <span class="tp__row">
                                    <i class="tp__logo"></i>
                                    @if ($key !== 'centered')<i class="tp__ad"></i><i class="tp__date"></i>@endif
                                </span>
                            @endif
                            <span class="tp__nav">@if ($key === 'compact')<i class="tp__logo tp__logo--sm"></i>@endif<b></b><b></b><b></b><b></b><b></b></span>
                        </span>
                        <strong>{{ $loop->iteration }}. {{ $label }}</strong>
                        <small>{{ $desc[$key] }}</small>
                    </label>
                @endforeach
            </div>
        </section>

        <section class="box">
            <h2>২. হেডারের অপশন</h2>
            <div class="theme__checks">
                @foreach ($toggles as $key => $label)
                    <label class="check"><input type="checkbox" name="{{ $key }}" value="1" @checked((bool) $val($key))> {{ $label }}</label>
                @endforeach
            </div>
            <div class="settings__grid">
                <label>লোগোর উচ্চতা: <b id="logo-h-out">{{ $val('header_logo_height') }}</b>px
                    <input type="range" name="header_logo_height" min="32" max="120" step="2" value="{{ $val('header_logo_height') }}" oninput="document.getElementById('logo-h-out').textContent=this.value">
                </label>
                <label>মেনুর লেখার সাইজ
                    <select name="nav_size">@foreach (config('settings.fields.nav_size.options') as $v => $l)<option value="{{ $v }}" @selected($val('nav_size') === $v)>{{ $l }}</option>@endforeach</select>
                </label>
                <label>মেনুর অবস্থান
                    <select name="nav_align">@foreach (config('settings.fields.nav_align.options') as $v => $l)<option value="{{ $v }}" @selected($val('nav_align') === $v)>{{ $l }}</option>@endforeach</select>
                </label>
            </div>
            <p class="hint">লোগো, ফেভিকন ও হালকা লোগো আপলোড হয় <a href="{{ route('admin.settings.edit') }}">সাইট সেটিংস → ব্র্যান্ডিং</a> অংশে।</p>
        </section>

        <section class="box">
            <h2>৩. রং ও থিম</h2>
            <p class="hint">একটি রঙের সেট চাপলেই নিচের তিনটি মূল রং বদলে যাবে (পরে আলাদাভাবেও বদলানো যায়)।</p>
            <div class="palettes">
                @foreach ($palettes as $key => $p)
                    <button type="button" class="palette" data-palette='@json(array_slice($p, 1))' title="{{ $p[0] }}">
                        <span><i style="background:{{ $p[1] }}"></i><i style="background:{{ $p[2] }}"></i><i style="background:{{ $p[4] ?? $p[3] }}"></i></span>{{ $p[0] }}
                    </button>
                @endforeach
            </div>
            <div class="settings__grid">
                <label>প্রধান রং (বাটন, শিরোনামের দাগ, লিংক)
                    <input type="color" name="color_primary" value="{{ $val('color_primary') }}" class="color-input" data-var="--brand">
                </label>
                <label>ভিডিও ও ফুটার ব্যান্ডের রং
                    <input type="color" name="color_header" value="{{ $val('color_header') }}" class="color-input">
                </label>
                <label>লিংক হোভার রং
                    <input type="color" name="color_link_hover" value="{{ $val('color_link_hover') }}" class="color-input">
                </label>
            </div>

            <h3 class="theme__sub">হেডারের নিজস্ব রং (ঐচ্ছিক)</h3>
            <p class="hint">টিক না দিলে বেছে নেওয়া ডিজাইনের নিজের রং থাকবে।</p>
            <div class="settings__grid">
                @foreach ($own as $key => [$label, $fallback])
                    @php($cur = $val($key))
                    <div class="owncolor">
                        <label class="check"><input type="checkbox" data-own="{{ $key }}" @checked(filled($cur))> {{ $label }}</label>
                        <input type="color" name="{{ $key }}" value="{{ filled($cur) ? $cur : $fallback }}" class="color-input" @disabled(blank($cur))>
                    </div>
                @endforeach
            </div>

            <h3 class="theme__sub">সাইটের চেহারা</h3>
            <div class="settings__grid">
                <label>কনটেন্টের প্রস্থ
                    <select name="theme_width">@foreach (config('settings.fields.theme_width.options') as $v => $l)<option value="{{ $v }}" @selected((string) $val('theme_width') === (string) $v)>{{ $l }}</option>@endforeach</select>
                </label>
                <label>ছবির কোণ
                    <select name="theme_radius">@foreach (config('settings.fields.theme_radius.options') as $v => $l)<option value="{{ $v }}" @selected((string) $val('theme_radius') === (string) $v)>{{ $l }}</option>@endforeach</select>
                </label>
            </div>
            <p class="hint">ফন্ট বদলাতে: <a href="{{ route('admin.fonts.index') }}">ফন্ট</a> পেজ।</p>
        </section>

        <div class="savebar"><button class="btn" type="submit">সংরক্ষণ করুন</button></div>
    </form>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('theme-form');
    // own-colour boxes: unchecked = disabled input = not sent = "use the design's colour"
    form.querySelectorAll('[data-own]').forEach(function (cb) {
        var input = form.querySelector('input[name="' + cb.getAttribute('data-own') + '"]');
        cb.addEventListener('change', function () { input.disabled = !cb.checked; });
    });
    var primary = form.querySelector('[name=color_primary]');
    primary.addEventListener('input', function () { form.style.setProperty('--brand', primary.value); });
    // palettes: [primary, band, hover, (header bg, header text, nav bg, nav text)]
    form.querySelectorAll('[data-palette]').forEach(function (b) {
        b.addEventListener('click', function () {
            var p = JSON.parse(b.getAttribute('data-palette'));
            ['color_primary', 'color_header', 'color_link_hover'].forEach(function (n, i) { form.querySelector('[name=' + n + ']').value = p[i]; });
            form.style.setProperty('--brand', p[0]);
            ['theme_header_bg', 'theme_header_text', 'theme_nav_bg', 'theme_nav_text'].forEach(function (n, i) {
                var cb = form.querySelector('[data-own=' + n + ']'), inp = form.querySelector('[name=' + n + ']');
                if (p[3 + i]) { inp.value = p[3 + i]; inp.disabled = false; cb.checked = true; } else { cb.checked = false; inp.disabled = true; }
            });
        });
    });
})();
</script>
@endpush
