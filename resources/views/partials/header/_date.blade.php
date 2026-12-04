<div class="masthead__date">
    @if (setting('header_show_date'))@php([$wd, $dt] = \App\Support\Bangla::headerDate(now()))<strong>{{ $wd }}<i class="hdr__sep">|</i>{{ $dt }}</strong>@endif
    @if (setting('header_show_tagline') && filled(setting('site_tagline')))<span>{{ setting('site_tagline') }}</span>@endif
    <div class="hdr__tools">
        <a class="hdr__archive" href="{{ route('archive') }}">আর্কাইভ</a>
        @include('partials.header._social')
    </div>
</div>
