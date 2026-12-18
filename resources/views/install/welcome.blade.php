<x-layouts.guest :title="__('Install')" width="max-w-2xl">
    @include('install.steps', ['step' => 1])
    <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Welcome to :name', ['name' => $brand['name']]) }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('Let’s check your server can run the application.') }}</p>

    <div class="mt-6 space-y-6">
        <div>
            <h2 class="mb-2 text-sm font-semibold">{{ __('PHP version') }}</h2>
            <div class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-2.5 text-sm dark:border-slate-800">
                <span>PHP {{ $requirements['php']['required'] }}+ ({{ __('you have :v', ['v' => $requirements['php']['current']]) }})</span>
                @include('install.check', ['ok' => $requirements['php']['ok']])
            </div>
        </div>
        <div>
            <h2 class="mb-2 text-sm font-semibold">{{ __('PHP extensions') }}</h2>
            <div class="grid gap-2 sm:grid-cols-3">
                @foreach ($requirements['extensions'] as $ext => $ok)
                    <div class="flex items-center justify-between rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800"><code>{{ $ext }}</code> @include('install.check', ['ok' => $ok])</div>
                @endforeach
            </div>
        </div>
        <div>
            <h2 class="mb-2 text-sm font-semibold">{{ __('Writable folders') }}</h2>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach ($requirements['writable'] as $dir => $ok)
                    <div class="flex items-center justify-between rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-800"><code>{{ $dir }}</code> @include('install.check', ['ok' => $ok])</div>
                @endforeach
            </div>
        </div>
    </div>

    @if ($requirements['ok'])
        <a href="{{ route('install.database') }}" class="btn btn-primary mt-8 w-full">{{ __('Continue') }} <x-icon name="arrow-right" class="size-4" /></a>
    @else
        <p class="mt-8 rounded-xl bg-rose-50 p-4 text-sm text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">{{ __('Fix the items marked in red, then reload this page. In cPanel use “Select PHP Version” for PHP and extensions, and “File Manager → Permissions” (755) for folders.') }}</p>
        <a href="{{ route('install.welcome') }}" class="btn btn-secondary mt-4 w-full">{{ __('Check again') }}</a>
    @endif
</x-layouts.guest>
