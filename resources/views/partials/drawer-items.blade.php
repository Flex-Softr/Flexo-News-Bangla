{{-- Slide-out menu items, any depth (accordion). Recursive. --}}
@foreach ($nodes as $n)
    <li>
        @if (! empty($n['children']))
            <details @if (\App\Services\NavigationService::isActive($n)) open @endif>
                <summary><span>{{ $n['label'] }}</span>@svg('fas-chevron-down', 'i chev')</summary>
                <ul>
                    <li><a href="{{ $n['url'] }}" @if ($n['new_tab']) target="_blank" rel="noopener" @endif>সব {{ $n['label'] }}</a></li>
                    @include('partials.drawer-items', ['nodes' => $n['children']])
                </ul>
            </details>
        @else
            <a href="{{ $n['url'] }}" @if ($n['new_tab']) target="_blank" rel="noopener" @endif>{{ $n['label'] }}</a>
        @endif
    </li>
@endforeach
