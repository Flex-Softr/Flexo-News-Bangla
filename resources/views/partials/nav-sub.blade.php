{{-- Drop-down list for the header menu (sub-menu and nested sub-menu). Recursive. --}}
<ul class="navsub">
    @foreach ($nodes as $n)
        <li @class(['has-sub' => ! empty($n['children'])])>
            <a href="{{ $n['url'] }}" @if ($n['new_tab']) target="_blank" rel="noopener" @endif>{{ $n['label'] }}</a>
            @if (! empty($n['children']))
                <button type="button" class="navsub__toggle" aria-label="খুলুন">›</button>
                @include('partials.nav-sub', ['nodes' => $n['children']])
            @endif
        </li>
    @endforeach
</ul>
