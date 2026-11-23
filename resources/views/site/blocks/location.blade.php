{{-- Home "area news" section. $data comes from HomepageService::locationWidget() --}}
<section class="locwidget" aria-label="{{ $data['title'] }}" data-locwidget data-style="{{ $data['style'] }}" data-feed="{{ route('location.feed') }}">
    <div class="locwidget__head">
        <h2 class="locwidget__title">{{ $data['title'] }}</h2>
        @if ($data['style'] === 'filter')
            <x-location-cascade name="loc" :selected="$data['first']['location']" :root="$data['root']" label="এলাকা" :auto="true" />
        @else
            <div class="locwidget__tabs" role="tablist" data-tabs>
                @foreach ($data['tabs'] as $tab)
                    <button type="button" role="tab" data-loc="{{ $tab->id }}" @class(['is-active' => $loop->first])>{{ $tab->name }}</button>
                @endforeach
            </div>
        @endif
    </div>
    @if ($data['style'] === 'tabs')
        <div class="locwidget__chips" data-chips>
            @foreach ($data['first']['children'] as $c)<button type="button" data-loc="{{ $c->id }}">{{ $c->name }}</button>@endforeach
        </div>
    @endif
    <div class="locwidget__body" data-body>
        @include('partials.location-list', ['articles' => $data['first']['articles'], 'location' => $data['first']['location']])
    </div>
</section>
