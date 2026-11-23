{{--
    Admin sidebar menu. To add a page: add one line to the right group below.
    ['label', route name, [route patterns that mark it active], icon, (optional) permission gate]
--}}
@php
    $user = auth()->user();

    // icon name => SVG inner markup (24x24, stroke icons)
    $icons = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/>',
        'articles' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h8"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'analytics' => '<path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/>',
        'categories' => '<path d="M4 6h16M4 12h16M4 18h10"/>',
        'location' => '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'layout' => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/>',
        'video' => '<rect x="3" y="5" width="14" height="14" rx="2"/><path d="M17 10l4-2v8l-4-2"/>',
        'ads' => '<path d="M3 11v2a1 1 0 0 0 1 1h3l5 4V6L7 10H4a1 1 0 0 0-1 1z"/><path d="M16 9a4 4 0 0 1 0 6"/>',
        'photocard' => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="M21 15l-5-5L5 21"/>',
        'theme' => '<circle cx="12" cy="12" r="9"/><path d="M12 3v18M3 12h9"/>',
        'fonts' => '<path d="M4 7V5h16v2M9 19h6M12 5v14"/>',
        'settings' => '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
        'system' => '<rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.5h.01M7 16.5h.01"/>',
        'users' => '<circle cx="9" cy="8" r="3"/><path d="M3 20a6 6 0 0 1 12 0M17 11a3 3 0 1 0 0-6M21 20a5 5 0 0 0-4-4.9"/>',
        'lock' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
    ];

    $groups = [
        'main' => ['label' => 'প্রধান', 'items' => [
            ['ড্যাশবোর্ড', 'admin.dashboard', ['admin.dashboard'], 'dashboard'],
            ['সংবাদ', 'admin.articles.index', ['admin.articles.index', 'admin.articles.edit'], 'articles'],
            ['নতুন সংবাদ', 'admin.articles.create', ['admin.articles.create'], 'plus'],
            ['অ্যানালিটিক্স', 'admin.analytics', ['admin.analytics'], 'analytics', $user->isNewsDesk()],
        ]],
        'content' => ['label' => 'কনটেন্ট', 'items' => [
            ['মিডিয়া', 'admin.media.index', ['admin.media.*'], 'photocard'],
            ['বিভাগ ও মেনু', 'admin.categories.index', ['admin.categories.*'], 'categories', $user->can('manage-categories')],
            ['লোকেশন', 'admin.locations.index', ['admin.locations.*'], 'location', $user->can('manage-categories')],
            ['ভিডিও', 'admin.videos.index', ['admin.videos.*'], 'video', $user->can('manage-videos')],
            ['বিজ্ঞাপন', 'admin.ads.index', ['admin.ads.*'], 'ads', $user->can('manage-ads')],
        ]],
        'design' => ['label' => 'ডিজাইন', 'items' => [
            ['হেডার মেনু', 'admin.menu.edit', ['admin.menu.*'], 'categories', $user->can('manage-categories')],
            ['হোম সাজান', 'admin.home-layout.edit', ['admin.home-layout.*'], 'layout', $user->can('manage-categories')],
            ['থিম ও হেডার', 'admin.theme.edit', ['admin.theme.*'], 'theme', $user->can('manage-settings')],
            ['ফটো কার্ড', 'admin.photocard.edit', ['admin.photocard.*'], 'photocard', $user->can('manage-settings')],
            ['ফন্ট', 'admin.fonts.index', ['admin.fonts.*'], 'fonts', $user->can('manage-settings')],
            ['সাইট সেটিংস', 'admin.settings.edit', ['admin.settings.*'], 'settings', $user->can('manage-settings')],
        ]],
        'account' => ['label' => 'সিস্টেম ও অ্যাকাউন্ট', 'items' => [
            ['সিস্টেম', 'admin.system', ['admin.system*'], 'system', $user->can('manage-settings')],
            ['স্টাফ', 'admin.users.index', ['admin.users.*'], 'users', $user->can('manage-users')],
            ['পাসওয়ার্ড', 'admin.password.edit', ['admin.password.*'], 'lock'],
        ]],
    ];

    $svg = fn (string $name) => '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true">'.($icons[$name] ?? '').'</svg>';
@endphp

<nav class="nav" aria-label="অ্যাডমিন মেনু">
    @foreach ($groups as $key => $group)
        @php
            $items = array_values(array_filter($group['items'], fn ($i) => $i[4] ?? true));
            $hasActive = collect($items)->contains(fn ($i) => request()->routeIs(...$i[2]));
        @endphp
        @continue(count($items) === 0)

        <div class="nav__group" data-group="{{ $key }}" @if ($hasActive) data-has-active @endif>
            <button type="button" class="nav__head" aria-expanded="true">
                <span>{{ $group['label'] }}</span>
                <svg class="ico ico--chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
            </button>
            <div class="nav__items">
                @foreach ($items as [$label, $route, $patterns, $icon])
                    <a href="{{ route($route) }}" title="{{ $label }}" @class(['nav__item', 'is-active' => request()->routeIs(...$patterns)])>
                        {!! $svg($icon) !!}<span>{{ $label }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach

    <div class="nav__group nav__group--plain">
        <div class="nav__items">
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="nav__item" title="সাইট দেখুন">
                {!! $svg('external') !!}<span>সাইট দেখুন</span>
            </a>
        </div>
    </div>
</nav>
