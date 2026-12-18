<x-layouts.guest :title="__('Install')" width="max-w-2xl">
    @include('install.steps', ['step' => 2])
    <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Database') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('Create a MySQL or MariaDB database and user in cPanel → MySQL Databases, then enter the details here. Tables are created automatically.') }}</p>

    <form method="POST" action="{{ route('install.database.save') }}" class="mt-6 space-y-4" x-data="{ busy: false }" @submit="busy = true">
        @csrf
        <x-field name="app_url" type="url" :label="__('Website URL')" :value="request()->getSchemeAndHttpHost()" required />
        <div class="grid gap-4 sm:grid-cols-[1fr_120px]">
            <x-field name="host" :label="__('Database host')" :value="$defaults['host'] ?: 'localhost'" required />
            <x-field name="port" type="number" :label="__('Port')" :value="$defaults['port'] ?: 3306" required />
        </div>
        <x-field name="database" :label="__('Database name')" :value="$defaults['database']" required />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="username" :label="__('Username')" :value="$defaults['username']" required autocomplete="off" />
            <x-field name="password" type="password" :label="__('Password')" autocomplete="new-password" />
        </div>
        <button class="btn btn-primary w-full" :disabled="busy">
            <span x-show="!busy">{{ __('Connect and create tables') }}</span>
            <span x-cloak x-show="busy">{{ __('Working… this can take a minute') }}</span>
        </button>
    </form>
</x-layouts.guest>
