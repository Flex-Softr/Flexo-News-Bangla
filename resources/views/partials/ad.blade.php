{{-- Usage: @include('partials.ad', ['slot' => 'sidebar', 'index' => 0]) -- prints nothing when the slot has no running ad. --}}
@foreach (app(\App\Services\AdService::class)->forSlot($slot, $index ?? 0) as $ad)
    <div class="ad ad--{{ $slot }}">
        <span class="ad__label">বিজ্ঞাপন</span>
        @if ($ad->type === 'code')
            {{-- Raw code is saved by admins only (AdRequest), so unescaped output is intentional. --}}
            {!! $ad->code !!}
        @elseif ($ad->image_url)
            @if ($ad->link_url)
                <a href="{{ $ad->link_url }}" rel="sponsored noopener nofollow" @if ($ad->new_tab) target="_blank" @endif>
                    <img src="{{ $ad->image_url }}" alt="{{ $ad->title }}" loading="lazy">
                </a>
            @else
                <img src="{{ $ad->image_url }}" alt="{{ $ad->title }}" loading="lazy">
            @endif
        @endif
    </div>
@endforeach
