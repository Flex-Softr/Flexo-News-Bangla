<div class="masthead__date">
    @if (setting('header_show_date'))<strong>{{ bn_fulldate(now()) }} খ্রিস্টাব্দ<i class="hdr__sep">|</i>{{ \App\Support\Bangla::banglaDate(now()) }}</strong>@endif
    @if (setting('header_show_tagline') && filled(setting('site_tagline')))<span>{{ setting('site_tagline') }}</span>@endif
    <div class="hdr__tools">
        <a class="hdr__archive" href="{{ route('archive') }}">আর্কাইভ</a>
        @include('partials.header._social')
    </div>
</div>
