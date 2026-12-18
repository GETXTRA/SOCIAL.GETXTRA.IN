@props(['title' => null, 'description' => null])
@php
    $menu = [
        ['features', __('Features')],
        ['instagram', __('Instagram')],
        ['facebook', __('Facebook')],
        ['ai-studio', __('AI Studio')],
        ['integrations', __('Integrations')],
        ['pricing', __('Pricing')],
        ['blog.index', __('Blog')],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    @include('partials.head', ['title' => $title, 'description' => $description])
</head>
<body class="bg-white dark:bg-slate-950" x-data="{ menu: false }">
<header class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/80 backdrop-blur dark:border-slate-800/70 dark:bg-slate-950/80">
    <div class="mx-auto flex h-16 max-w-7xl items-center gap-6 px-4 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5">
            <x-icon name="logo" class="size-8" />
            <span class="text-lg font-bold text-slate-900 dark:text-white">{{ $brand['name'] }}</span>
        </a>
        <nav class="hidden flex-1 items-center gap-1 lg:flex">
            @foreach ($menu as [$route, $label])
                <a href="{{ route($route) }}" @class(['rounded-lg px-3 py-2 text-sm font-medium transition hover:text-slate-900 dark:hover:text-white', 'text-brand-600 dark:text-brand-400' => request()->routeIs($route), 'text-slate-600 dark:text-slate-400' => ! request()->routeIs($route)])>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="ml-auto flex items-center gap-1">
            @include('partials.locale-switcher')
            @include('partials.theme-toggle')
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-primary hidden sm:inline-flex">{{ __('Dashboard') }}</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-ghost hidden sm:inline-flex">{{ __('Sign in') }}</a>
                <a href="{{ route('register') }}" class="btn btn-primary hidden sm:inline-flex">{{ __('Start free trial') }}</a>
            @endauth
            <button type="button" @click="menu = !menu" class="btn btn-ghost !p-2 lg:hidden" aria-label="{{ __('Open menu') }}"><x-icon name="menu" /></button>
        </div>
    </div>
    <div x-cloak x-show="menu" x-transition class="border-t border-slate-200 px-4 py-4 lg:hidden dark:border-slate-800">
        <nav class="grid gap-1">
            @foreach ($menu as [$route, $label])
                <a href="{{ route($route) }}" class="nav-link">{{ $label }}</a>
            @endforeach
            <a href="{{ route('demo') }}" class="nav-link">{{ __('Live demo') }}</a>
            <a href="{{ route('contact') }}" class="nav-link">{{ __('Contact') }}</a>
        </nav>
        <div class="mt-4 grid grid-cols-2 gap-2">
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-primary col-span-2">{{ __('Dashboard') }}</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-secondary">{{ __('Sign in') }}</a>
                <a href="{{ route('register') }}" class="btn btn-primary">{{ __('Start free trial') }}</a>
            @endauth
        </div>
    </div>
</header>

<main>
    @if (session('status') || $errors->any())
        <div class="mx-auto max-w-3xl px-4 pt-6"><x-flash /></div>
    @endif
    {{ $slot }}
</main>

<footer class="border-t border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-900/50">
    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-2 lg:grid-cols-5 lg:px-8">
        <div class="lg:col-span-2">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <x-icon name="logo" class="size-8" />
                <span class="text-lg font-bold text-slate-900 dark:text-white">{{ $brand['name'] }}</span>
            </a>
            <p class="mt-4 max-w-sm text-sm text-slate-600 dark:text-slate-400">{{ __('AI social media automation and marketing for Instagram and Facebook, built on the official Meta Graph API.') }}</p>
            <p class="mt-4 text-sm font-semibold gradient-text">{{ $brand['tagline'] }}</p>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Product') }}</h3>
            <ul class="mt-4 space-y-2 text-sm text-slate-600 dark:text-slate-400">
                <li><a class="hover:text-brand-600" href="{{ route('features') }}">{{ __('Features') }}</a></li>
                <li><a class="hover:text-brand-600" href="{{ route('instagram') }}">{{ __('Instagram Automation') }}</a></li>
                <li><a class="hover:text-brand-600" href="{{ route('facebook') }}">{{ __('Facebook Automation') }}</a></li>
                <li><a class="hover:text-brand-600" href="{{ route('ai-studio') }}">{{ __('AI Content Studio') }}</a></li>
                <li><a class="hover:text-brand-600" href="{{ route('pricing') }}">{{ __('Pricing') }}</a></li>
                <li><a class="hover:text-brand-600" href="{{ route('demo') }}">{{ __('Live demo') }}</a></li>
            </ul>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Resources') }}</h3>
            <ul class="mt-4 space-y-2 text-sm text-slate-600 dark:text-slate-400">
                <li><a class="hover:text-brand-600" href="{{ route('integrations') }}">{{ __('Integrations') }}</a></li>
                <li><a class="hover:text-brand-600" href="{{ route('blog.index') }}">{{ __('Blog') }}</a></li>
                <li><a class="hover:text-brand-600" href="{{ route('help') }}">{{ __('Help Center') }}</a></li>
                <li><a class="hover:text-brand-600" href="{{ route('contact') }}">{{ __('Contact') }}</a></li>
            </ul>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Legal') }}</h3>
            <ul class="mt-4 space-y-2 text-sm text-slate-600 dark:text-slate-400">
                <li><a class="hover:text-brand-600" href="{{ route('legal.privacy') }}">{{ __('Privacy Policy') }}</a></li>
                <li><a class="hover:text-brand-600" href="{{ route('legal.terms') }}">{{ __('Terms and Conditions') }}</a></li>
                <li><a class="hover:text-brand-600" href="{{ route('legal.refund') }}">{{ __('Refund Policy') }}</a></li>
                <li><a class="hover:text-brand-600" href="{{ route('legal.data-deletion') }}">{{ __('Data Deletion') }}</a></li>
            </ul>
        </div>
    </div>
    <div class="border-t border-slate-200 py-6 text-center text-xs text-slate-500 dark:border-slate-800">
        &copy; {{ date('Y') }} {{ $brand['name'] }}. {{ __('Developed by') }} <a href="https://getxtra.in" class="font-medium hover:text-brand-600" rel="noopener">{{ $brand['developer'] }}</a>.
        {{ __('Facebook and Instagram are trademarks of Meta Platforms, Inc. :name is not affiliated with or endorsed by Meta.', ['name' => $brand['name']]) }}
    </div>
</footer>
</body>
</html>
