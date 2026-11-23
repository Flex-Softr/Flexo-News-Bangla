{{-- $withLogo: compact design puts the logo inside the bar --}}
<div class="navbar">
    <nav class="container nav{{ $navCenter ? ' nav--center' : '' }}" aria-label="প্রধান মেনু">
        @if (! empty($withLogo))@include('partials.header._logo')@endif
        @if (setting('header_show_home'))
            <a class="nav__home" href="{{ route('home') }}" aria-label="প্রচ্ছদ" @class(['is-active' => request()->routeIs('home')])>
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/></svg>
            </a>
        @endif
        <div class="nav__scroll">
            @foreach ($navTree as $node)
                @php $active = \App\Services\NavigationService::isActive($node); @endphp
                @if ($node['children'])
                    <span class="nav__item" data-sub>
                        <a href="{{ $node['url'] }}" @class(['is-active' => $active]) @if ($node['new_tab']) target="_blank" rel="noopener" @endif>{{ $node['label'] }}</a>
                        <button type="button" class="nav__caret" aria-label="{{ $node['label'] }} — সাব-মেনু" aria-expanded="false">▾</button>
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
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                </button>
            @endif
            <button type="button" class="icon-btn" data-drawer-open aria-label="মেনু খুলুন" aria-controls="drawer">
                <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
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
