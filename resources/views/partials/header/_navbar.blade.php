{{-- $withLogo: compact design puts the logo inside the bar --}}
<div class="navbar">
    <nav class="container nav{{ $navCenter ? ' nav--center' : '' }}" aria-label="প্রধান মেনু">
        @if (! empty($withLogo))@include('partials.header._logo')@endif
        @if (setting('header_show_home'))
            <a class="nav__home" href="{{ route('home') }}" aria-label="প্রচ্ছদ" @class(['is-active' => request()->routeIs('home')])>
                @svg('fas-house', 'i i--lg')
            </a>
        @endif
        <div class="nav__scroll">
            @foreach ($navTree as $node)
                @php $active = \App\Services\NavigationService::isActive($node); @endphp
                @if ($node['children'])
                    <span class="nav__item" data-sub>
                        <a href="{{ $node['url'] }}" @class(['is-active' => $active]) @if ($node['new_tab']) target="_blank" rel="noopener" @endif>{{ $node['label'] }}</a>
                        <button type="button" class="nav__caret" aria-label="{{ $node['label'] }} — সাব-মেনু" aria-expanded="false">@svg('fas-chevron-down', 'i')</button>
                        <template data-subtpl>@include('partials.nav-sub', ['nodes' => $node['children']])</template>
                    </span>
                @else
                    <a href="{{ $node['url'] }}" @class(['is-active' => $active]) @if ($node['new_tab']) target="_blank" rel="noopener" @endif>{{ $node['label'] }}</a>
                @endif
            @endforeach
        </div>
        <div class="nav__tools">
            @if (setting('header_show_search'))
                <button type="button" class="icon-btn" data-search-toggle aria-label="অনুসন্ধান">
                    @svg('fas-magnifying-glass', 'i i--lg')
                </button>
            @endif
            <button type="button" class="icon-btn" data-drawer-open aria-label="মেনু খুলুন" aria-controls="drawer">
                @svg('fas-bars', 'i i--lg')
            </button>
        </div>
    </nav>
    @if (setting('header_show_search'))
        <form class="search" action="{{ route('search') }}" method="get" role="search" hidden data-search>
            <div class="container search__inner">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="খুঁজুন…" aria-label="অনুসন্ধান" minlength="2" maxlength="80" required>
                <button type="submit">খুঁজুন</button>
            </div>
        </form>
    @endif
</div>
