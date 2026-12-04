{{-- The sidebar column: widgets in the order (and on/off state) chosen in Admin -> সাইডবার. --}}
@foreach (\App\Support\Sidebar::widgets() as $w)
    @if ($w['on'])
        @include('partials.widgets.'.$w['key'])
    @endif
@endforeach
