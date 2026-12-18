<x-layouts.guest :title="__('Invitation')">
    <span class="flex size-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"><x-icon name="users" class="size-6" /></span>
    <h1 class="mt-4 text-xl font-bold text-slate-900 dark:text-white">{{ __('Join :workspace', ['workspace' => $invitation->workspace->name]) }}</h1>
    <p class="mt-2 text-sm text-slate-500">{{ __('Sign in or create an account with :email to accept this invitation.', ['email' => $invitation->email]) }}</p>
    <div class="mt-6 grid gap-3">
        <a href="{{ route('login') }}" class="btn btn-primary">{{ __('Sign in') }}</a>
        <a href="{{ route('register', ['email' => $invitation->email]) }}" class="btn btn-secondary">{{ __('Create account') }}</a>
    </div>
</x-layouts.guest>
