{{--
    Admin sidebar menu. To add a page: add one line to the right group below.
    ['label', route name, [route patterns that mark it active], icon, (optional) permission gate]
--}}
@php
    $user = auth()->user();

    // icon name => Font Awesome (Free) solid icon, via the owenvoke/blade-fontawesome package
    $faIcons = [
        'dashboard' => 'gauge-high', 'articles' => 'newspaper', 'plus' => 'plus', 'analytics' => 'chart-line',
        'photocard' => 'image', 'categories' => 'folder-tree', 'location' => 'location-dot', 'video' => 'video',
        'ads' => 'bullhorn', 'layout' => 'table-cells-large', 'theme' => 'palette', 'fonts' => 'font',
        'settings' => 'sliders', 'system' => 'server', 'users' => 'users', 'lock' => 'lock',
        'page' => 'file-lines', 'inbox' => 'inbox', 'bell' => 'bell', 'external' => 'arrow-up-right-from-square',
    ];

    $groups = [
        'main' => ['label' => 'প্রধান', 'items' => [
            ['ড্যাশবোর্ড', 'admin.dashboard', ['admin.dashboard'], 'dashboard'],
            ['সংবাদ', 'admin.articles.index', ['admin.articles.index', 'admin.articles.edit'], 'articles'],
            ['নতুন সংবাদ', 'admin.articles.create', ['admin.articles.create'], 'plus'],
            ['বার্তা', 'admin.inbox.index', ['admin.inbox.*'], 'inbox', $user->can('manage-inbox')],
            ['নোটিফিকেশন', 'admin.push.index', ['admin.push.*'], 'bell', $user->can('manage-push')],
            ['অ্যানালিটিক্স', 'admin.analytics', ['admin.analytics'], 'analytics', $user->isNewsDesk()],
        ]],
        'content' => ['label' => 'কনটেন্ট', 'items' => [
            ['মিডিয়া', 'admin.media.index', ['admin.media.*'], 'photocard'],
            ['বিভাগ ও মেনু', 'admin.categories.index', ['admin.categories.*'], 'categories', $user->can('manage-categories')],
            ['লোকেশন', 'admin.locations.index', ['admin.locations.*'], 'location', $user->can('manage-categories')],
            ['প্রতিনিধি', 'admin.reporters.index', ['admin.reporters.*'], 'users', $user->can('manage-reporters')],
            ['পেজ', 'admin.pages.index', ['admin.pages.*'], 'page', $user->can('manage-pages')],
            ['ভিডিও', 'admin.videos.index', ['admin.videos.*'], 'video', $user->can('manage-videos')],
            ['বিজ্ঞাপন', 'admin.ads.index', ['admin.ads.*'], 'ads', $user->can('manage-ads')],
        ]],
        'design' => ['label' => 'ডিজাইন', 'items' => [
            ['হেডার মেনু', 'admin.menu.edit', ['admin.menu.*'], 'categories', $user->can('manage-categories')],
            ['হোম সাজান', 'admin.home-layout.edit', ['admin.home-layout.*'], 'layout', $user->can('manage-categories')],
            ['সাইডবার', 'admin.sidebar.edit', ['admin.sidebar.*'], 'layout', $user->can('manage-categories')],
            ['থিম ও হেডার', 'admin.theme.edit', ['admin.theme.*'], 'theme', $user->can('manage-settings')],
            ['ফটো কার্ড', 'admin.photocard.edit', ['admin.photocard.*'], 'photocard', $user->can('manage-settings')],
            ['ফন্ট', 'admin.fonts.index', ['admin.fonts.*'], 'fonts', $user->can('manage-settings')],
            ['সাইট সেটিংস', 'admin.settings.edit', ['admin.settings.*'], 'settings', $user->can('manage-settings')],
        ]],
        'account' => ['label' => 'সিস্টেম ও অ্যাকাউন্ট', 'items' => [
            ['সিস্টেম', 'admin.system', ['admin.system*'], 'system', $user->can('manage-settings')],
            ['স্টাফ', 'admin.users.index', ['admin.users.*'], 'users', $user->can('manage-users')],
            ['পাসওয়ার্ড', 'admin.password.edit', ['admin.password.*'], 'lock'],
            ['দুই ধাপে লগইন', 'admin.two-factor.show', ['admin.two-factor.*'], 'lock'],
        ]],
    ];

    $unread = \App\Models\Submission::unreadCount();
    $svg = fn (string $name) => svg('fas-'.($faIcons[$name] ?? 'circle'), 'ico')->toHtml();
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
                @svg('fas-chevron-down', 'ico ico--chev')
            </button>
            <div class="nav__items">
                @foreach ($items as [$label, $route, $patterns, $icon])
                    <a href="{{ route($route) }}" title="{{ $label }}" @class(['nav__item', 'is-active' => request()->routeIs(...$patterns)])>
                        {!! $svg($icon) !!}<span>{{ $label }}</span>@if ($route === 'admin.inbox.index' && $unread > 0)<b class="nav__badge">{{ $unread }}</b>@endif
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
