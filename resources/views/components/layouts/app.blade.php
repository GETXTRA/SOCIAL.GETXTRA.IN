@props(['title' => null])
@php
    $user = auth()->user();
    $ws = workspace();

    $nav = [
        [__('Workspace'), [
            ['dashboard', __('Dashboard'), 'home', 'dashboard'],
            ['posts.create', __('New post'), 'plus', 'posts.create'],
            ['calendar.index', __('Calendar'), 'calendar', 'calendar.*'],
            ['posts.index', __('Posts'), 'megaphone', 'posts.index'],
            [null, __('AI Studio'), 'sparkles', null, 'Phase 3'],
            [null, __('Inbox'), 'chat', null, 'Phase 4'],
            [null, __('Automations'), 'bolt', null, 'Phase 7'],
            [null, __('Analytics'), 'chart', null, 'Phase 6'],
            ['media.index', __('Media library'), 'photo', 'media.*'],
            ['accounts.index', __('Accounts'), 'link', 'accounts.*'],
        ]],
        [__('Settings'), [
            ['settings.workspace', __('Brand'), 'building', 'settings.workspace'],
            ['settings.profile', __('Profile'), 'user', 'settings.profile'],
            ['settings.security', __('Security'), 'lock', 'settings.security'],
        ]],
    ];
    if ($user?->is_super_admin) {
        $nav[] = [__('System'), [
            ['admin.settings.edit', __('App settings'), 'cog', 'admin.settings.*'],
            ['admin.system', __('System health'), 'server', 'admin.system'],
            ['admin.updates.index', __('Updates'), 'arrow-path', 'admin.updates.*'],
            ['admin.audit', __('Audit logs'), 'shield', 'admin.audit'],
            ['admin.deletions', __('Data deletion'), 'trash', 'admin.deletions'],
        ]];
    }

    $searchItems = collect($nav)->flatMap(fn ($group) => collect($group[1])
        ->filter(fn ($item) => $item[0] !== null)
        ->map(fn ($item) => ['label' => $item[1], 'url' => route($item[0]), 'group' => $group[0]]))
        ->values();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $user?->theme ?? 'system' }}">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="min-h-screen" x-data="commandPalette(@js($searchItems))" @keydown.window.prevent.ctrl.k="show()" @keydown.window.prevent.meta.k="show()">

{{-- Mobile overlay --}}
<div x-cloak x-show="$store.sidebar.mobileOpen" x-transition.opacity @click="$store.sidebar.mobileOpen = false" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"></div>

{{-- Sidebar --}}
<aside id="sidebar"
       class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-slate-200 bg-white transition-all duration-200 lg:translate-x-0 dark:border-slate-800 dark:bg-slate-900"
       :class="{ 'translate-x-0': $store.sidebar.mobileOpen, 'lg:w-20': $store.sidebar.collapsed }">
    <div class="flex h-16 items-center gap-2.5 border-b border-slate-200 px-5 dark:border-slate-800">
        <x-icon name="logo" class="size-8 shrink-0" />
        <span class="truncate text-lg font-bold text-slate-900 dark:text-white" :class="{ 'lg:hidden': $store.sidebar.collapsed }">{{ $brand['name'] }}</span>
    </div>


    <nav class="flex-1 space-y-6 overflow-y-auto p-3" id="main-nav">
        @foreach ($nav as [$group, $items])
            <div>
                <p class="mb-2 px-3 text-xs font-semibold tracking-wider text-slate-400 uppercase" :class="{ 'lg:hidden': $store.sidebar.collapsed }">{{ $group }}</p>
                <div class="space-y-1">
                    @foreach ($items as $item)
                        @php [$route, $label, $icon, $pattern] = $item; $soon = $item[4] ?? null; @endphp
                        @if ($route)
                            <a href="{{ route($route) }}" title="{{ $label }}" @class(['nav-link', 'nav-link-active' => request()->routeIs($pattern)])>
                                <x-icon :name="$icon" class="size-5 shrink-0" />
                                <span class="truncate" :class="{ 'lg:hidden': $store.sidebar.collapsed }">{{ $label }}</span>
                            </a>
                        @else
                            <span title="{{ $label }} — {{ __('coming in :phase', ['phase' => $soon]) }}" class="nav-link cursor-not-allowed opacity-50 hover:bg-transparent">
                                <x-icon :name="$icon" class="size-5 shrink-0" />
                                <span class="flex-1 truncate" :class="{ 'lg:hidden': $store.sidebar.collapsed }">{{ $label }}</span>
                                <span class="badge bg-slate-100 text-[10px] text-slate-500 dark:bg-slate-800" :class="{ 'lg:hidden': $store.sidebar.collapsed }">{{ __('Soon') }}</span>
                            </span>
                        @endif
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    <div class="border-t border-slate-200 p-3 dark:border-slate-800">
        <button type="button" @click="$store.sidebar.toggle()" class="nav-link hidden w-full lg:flex">
            <x-icon name="chevrons-left" class="size-5 shrink-0 transition" ::class="{ 'rotate-180': $store.sidebar.collapsed }" />
            <span :class="{ 'lg:hidden': $store.sidebar.collapsed }">{{ __('Collapse') }}</span>
        </button>
    </div>
</aside>

{{-- Main column --}}
<div class="transition-all duration-200 lg:pl-64" :class="{ 'lg:!pl-20': $store.sidebar.collapsed }">
    <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/80 px-4 backdrop-blur sm:px-6 dark:border-slate-800 dark:bg-slate-900/80">
        <button type="button" @click="$store.sidebar.mobileOpen = true" class="btn-ghost btn !p-2 lg:hidden" aria-label="{{ __('Open menu') }}"><x-icon name="menu" /></button>

        <button type="button" @click="show()" id="search-button"
                class="flex max-w-md flex-1 items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-400 hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800/50">
            <x-icon name="search" class="size-4" />
            <span class="flex-1 text-left">{{ __('Search…') }}</span>
            <kbd class="hidden rounded border border-slate-200 px-1.5 text-xs sm:inline dark:border-slate-700">Ctrl K</kbd>
        </button>

        <div class="ml-auto flex items-center gap-1">
            @include('partials.locale-switcher')
            @include('partials.theme-toggle')

            @if ($ws)
            <div class="relative" x-data="notifications('{{ route('notifications.index') }}', '{{ route('notifications.read') }}')" id="notifications-bell">
                    <button type="button" @click="open = !open" class="btn-ghost btn relative !p-2" aria-label="{{ __('Notifications') }}">
                        <x-icon name="bell" />
                        <span x-cloak x-show="unread > 0" x-text="unread > 9 ? '9+' : unread" class="absolute -top-0.5 -right-0.5 flex size-4 items-center justify-center rounded-full bg-rose-500 text-[10px] font-bold text-white"></span>
                    </button>
                    <div x-cloak x-show="open" x-transition @click.outside="open = false" class="card absolute right-0 mt-2 w-80 overflow-hidden">
                        <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                            <p class="text-sm font-semibold">{{ __('Notifications') }}</p>
                            <button type="button" @click="markAllRead()" class="text-xs text-brand-600 hover:underline dark:text-brand-400">{{ __('Mark all read') }}</button>
                        </div>
                        <div class="max-h-80 overflow-y-auto">
                            <template x-for="n in items" :key="n.id">
                                <a :href="n.url || '#'" class="block border-b border-slate-100 px-4 py-3 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/50" :class="{ 'bg-brand-50/50 dark:bg-brand-500/5': !n.read }">
                                    <p class="text-sm font-medium" x-text="n.title"></p>
                                    <p class="text-xs text-slate-500" x-text="n.body"></p>
                                    <p class="mt-1 text-[11px] text-slate-400" x-text="n.time"></p>
                                </a>
                            </template>
                            <p x-show="items.length === 0" class="px-4 py-8 text-center text-sm text-slate-500">{{ __('You’re all caught up.') }}</p>
                        </div>
                    </div>
            </div>
            @endif

            <div class="relative" x-data="{ open: false }">
                <button type="button" @click="open = !open" class="ml-1 flex size-9 items-center justify-center rounded-full bg-linear-to-br from-brand-500 to-accent-500 text-sm font-semibold text-white" aria-label="{{ __('Account menu') }}">
                    {{ $user?->initials() }}
                </button>
                <div x-cloak x-show="open" x-transition @click.outside="open = false" class="card absolute right-0 mt-2 w-56 p-2">
                    <div class="px-3 py-2">
                        <p class="truncate text-sm font-semibold">{{ $user?->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $user?->email }}</p>
                    </div>
                    @if ($ws)
                        <a href="{{ route('settings.profile') }}" class="nav-link"><x-icon name="user" class="size-4" /> {{ __('Profile') }}</a>
                        <a href="{{ route('settings.security') }}" class="nav-link"><x-icon name="lock" class="size-4" /> {{ __('Security') }}</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="nav-link w-full text-rose-600 dark:text-rose-400"><x-icon name="logout" class="size-4" /> {{ __('Sign out') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    @if ($user?->is_super_admin && ! request()->routeIs('admin.updates.*'))
        @php $updater = app(\App\Support\Updates\Updater::class); @endphp
        @if ($updater->pendingFinalize())
            <div class="bg-amber-500 px-4 py-2 text-center text-sm text-white">
                {{ __('An update is waiting to be finished. The site is in maintenance mode.') }}
                <a href="{{ route('admin.updates.index') }}" class="font-semibold underline">{{ __('Finish update') }}</a>
            </div>
        @elseif ($updater->updateAvailable())
            <div class="bg-brand-600 px-4 py-2 text-center text-sm text-white">
                {{ __('Version :version is available.', ['version' => $updater->latest()->version]) }}
                <a href="{{ route('admin.updates.index') }}" class="font-semibold underline">{{ __('View update') }}</a>
            </div>
        @endif
    @endif


    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash />
        {{ $slot }}
    </main>
</div>

{{-- Command palette --}}
<div x-cloak x-show="open" class="fixed inset-0 z-50 flex items-start justify-center bg-slate-900/50 px-4 pt-[15vh] backdrop-blur-sm" @keydown.escape.window="open = false">
    <div @click.outside="open = false" class="card w-full max-w-lg overflow-hidden" role="dialog" aria-label="{{ __('Search') }}">
        <div class="flex items-center gap-3 border-b border-slate-200 px-4 dark:border-slate-800">
            <x-icon name="search" class="size-5 text-slate-400" />
            <input x-ref="search" x-model="query" @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="go()"
                   type="text" placeholder="{{ __('Search pages and settings…') }}" class="w-full border-0 bg-transparent py-4 text-sm focus:ring-0 focus:outline-none">
        </div>
        <ul class="max-h-80 overflow-y-auto p-2">
            <template x-for="(item, i) in results" :key="item.url">
                <li>
                    <a :href="item.url" @mouseenter="active = i" class="flex items-center justify-between rounded-lg px-3 py-2 text-sm" :class="active === i ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300' : ''">
                        <span x-text="item.label"></span>
                        <span class="text-xs text-slate-400" x-text="item.group"></span>
                    </a>
                </li>
            </template>
            <li x-show="results.length === 0" class="px-3 py-6 text-center text-sm text-slate-500">{{ __('No results') }}</li>
        </ul>
    </div>
</div>

{{ $after ?? '' }}
</body>
</html>
