@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="bg-white dark:bg-slate-950">
<header class="border-b border-slate-200 dark:border-slate-800">
    <div class="mx-auto flex h-16 max-w-3xl items-center gap-4 px-4 sm:px-6">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5">
            <x-icon name="logo" class="size-8" />
            <span class="text-lg font-bold text-slate-900 dark:text-white">{{ $brand['name'] }}</span>
        </a>
        <div class="ml-auto flex items-center gap-1">
            @include('partials.theme-toggle')
        </div>
    </div>
</header>
<main>
    @if (session('status') || $errors->any())
        <div class="mx-auto max-w-3xl px-4 pt-6"><x-flash /></div>
    @endif
    {{ $slot }}
</main>
<footer class="border-t border-slate-200 py-6 text-center text-xs text-slate-500 dark:border-slate-800">
    <a href="{{ route('legal.privacy') }}" class="hover:underline">{{ __('Privacy Policy') }}</a> ·
    <a href="{{ route('legal.terms') }}" class="hover:underline">{{ __('Terms') }}</a> ·
    <a href="{{ route('legal.data-deletion') }}" class="hover:underline">{{ __('Data Deletion') }}</a>
</footer>
</body>
</html>
