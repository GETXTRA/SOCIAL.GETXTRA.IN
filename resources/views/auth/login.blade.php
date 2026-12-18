<x-layouts.guest :title="__('Sign in')">
    <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Welcome back') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('Sign in to your account') }}</p>

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf
        <x-field name="email" type="email" :label="__('Email')" required autofocus autocomplete="username" />
        <div>
            <div class="mb-1.5 flex items-center justify-between">
                <label for="f-password" class="label !mb-0">{{ __('Password') }}</label>
                <a href="{{ route('password.request') }}" class="text-xs text-brand-600 hover:underline dark:text-brand-400">{{ __('Forgot password?') }}</a>
            </div>
            <x-field name="password" type="password" required autocomplete="current-password" />
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-400">
            <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"> {{ __('Remember me') }}
        </label>
        <button class="btn btn-primary w-full">{{ __('Sign in') }}</button>
    </form>

    @if (settings()->bool('auth.registration_enabled', true))
        <p class="mt-6 text-center text-sm text-slate-500">{{ __('New here?') }} <a href="{{ route('register') }}" class="font-semibold text-brand-600 hover:underline dark:text-brand-400">{{ __('Start your free trial') }}</a></p>
    @endif
</x-layouts.guest>
