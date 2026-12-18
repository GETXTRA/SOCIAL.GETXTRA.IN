<x-layouts.guest :title="__('Install')" width="max-w-2xl">
    @include('install.steps', ['step' => 3])
    <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Super admin account') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('This account manages the whole platform: users, plans, settings and system health.') }}</p>

    <form method="POST" action="{{ route('install.admin.save') }}" class="mt-6 space-y-4">
        @csrf
        <x-field name="site_name" :label="__('Site name')" value="SocialXTRA" required maxlength="100" />
        <x-field name="name" :label="__('Your name')" required autocomplete="name" />
        <x-field name="email" type="email" :label="__('Admin email')" required autocomplete="email" />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="password" type="password" :label="__('Password')" required autocomplete="new-password" :help="__('At least 10 characters with upper and lower case letters and numbers.')" />
            <x-field name="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" />
        </div>
        <button class="btn btn-primary w-full">{{ __('Finish installation') }}</button>
    </form>

    <div class="mt-8 rounded-xl bg-slate-50 p-4 text-xs text-slate-600 dark:bg-slate-800/50 dark:text-slate-400">
        <p class="font-semibold text-slate-900 dark:text-white">{{ __('After installing, add this cron job in cPanel (every minute):') }}</p>
        <code class="mt-2 block break-all">* * * * * {{ PHP_BINARY }} {{ base_path('artisan') }} schedule:run >> /dev/null 2>&1</code>
    </div>
</x-layouts.guest>
