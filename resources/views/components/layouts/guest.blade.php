@props(['title' => null, 'width' => 'max-w-md'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="min-h-screen">
<div class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden px-4 py-12">
    <div class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top,_var(--color-brand-100),_transparent_60%)] dark:bg-[radial-gradient(ellipse_at_top,_rgba(99,102,241,0.15),_transparent_60%)]"></div>
    <div class="absolute top-4 right-4 flex items-center gap-1">
        @include('partials.locale-switcher')
        @include('partials.theme-toggle')
    </div>
    <a href="{{ \App\Support\Installer::isInstalled() ? route('login') : '#' }}" class="mb-8 flex items-center gap-2.5">
        <x-icon name="logo" class="size-10" />
        <span class="text-xl font-bold text-slate-900 dark:text-white">{{ $brand['name'] }}</span>
    </a>
    <div class="card w-full {{ $width }} p-6 sm:p-8">
        <x-flash />
        {{ $slot }}
    </div>
    <p class="mt-8 text-xs text-slate-500">&copy; {{ date('Y') }} {{ $brand['name'] }} · <a href="{{ route('legal.privacy') }}" class="hover:underline">{{ __('Privacy Policy') }}</a> · <a href="{{ route('legal.terms') }}" class="hover:underline">{{ __('Terms') }}</a></p>
</div>
</body>
</html>
