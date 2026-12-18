<x-layouts.guest :title="__('Forgot password')">
    <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Reset your password') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('Enter your email and we will send you a reset link.') }}</p>

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
        @csrf
        <x-field name="email" type="email" :label="__('Email')" required autofocus autocomplete="email" />
        <button class="btn btn-primary w-full">{{ __('Send reset link') }}</button>
    </form>
    <p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="text-brand-600 hover:underline dark:text-brand-400">{{ __('Back to sign in') }}</a></p>
</x-layouts.guest>
