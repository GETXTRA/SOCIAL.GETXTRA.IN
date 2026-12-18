<x-layouts.guest :title="__('Verify email')">
    <span class="flex size-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"><x-icon name="mail" class="size-6" /></span>
    <h1 class="mt-4 text-xl font-bold text-slate-900 dark:text-white">{{ __('Check your inbox') }}</h1>
    <p class="mt-2 text-sm text-slate-500">{{ __('We sent a verification link to :email. Click it to activate your account.', ['email' => auth()->user()->email]) }}</p>

    <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
        @csrf
        <button class="btn btn-primary w-full">{{ __('Resend verification email') }}</button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="mt-3">
        @csrf
        <button class="btn btn-ghost w-full">{{ __('Sign out') }}</button>
    </form>
</x-layouts.guest>
