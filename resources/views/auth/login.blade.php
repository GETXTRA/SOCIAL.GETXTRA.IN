<x-layouts.guest :title="__('Sign in')">
    <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Welcome back') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('Sign in to your account') }}</p>

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf
        <x-field name="email" type="email" :label="__('Email')" required autofocus autocomplete="username" />
        <x-field name="password" type="password" :label="__('Password')" required autocomplete="current-password" />
        <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-400">
            <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"> {{ __('Remember me') }}
        </label>
        <button class="btn btn-primary w-full">{{ __('Sign in') }}</button>
    </form>

</x-layouts.guest>
