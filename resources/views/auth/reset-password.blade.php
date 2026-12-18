<x-layouts.guest :title="__('Reset password')">
    <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Choose a new password') }}</h1>

    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" type="email" :label="__('Email')" :value="$email" required autocomplete="username" />
        <x-field name="password" type="password" :label="__('New password')" required autofocus autocomplete="new-password" />
        <x-field name="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" />
        <button class="btn btn-primary w-full">{{ __('Reset password') }}</button>
    </form>
</x-layouts.guest>
