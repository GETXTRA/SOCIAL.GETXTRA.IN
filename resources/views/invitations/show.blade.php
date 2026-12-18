<x-layouts.guest :title="__('Invitation')">
    <span class="flex size-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"><x-icon name="users" class="size-6" /></span>
    <h1 class="mt-4 text-xl font-bold text-slate-900 dark:text-white">{{ __('Join :workspace', ['workspace' => $invitation->workspace->name]) }}</h1>
    <p class="mt-2 text-sm text-slate-500">{{ __('You have been invited as :role.', ['role' => __(ucfirst($invitation->role))]) }}</p>
    @error('invitation') <p class="mt-4 text-sm text-rose-600">{{ $message }}</p> @enderror
    <form method="POST" action="{{ route('invitations.accept', $token) }}" class="mt-6">
        @csrf
        <button class="btn btn-primary w-full">{{ __('Accept invitation') }}</button>
    </form>
</x-layouts.guest>
