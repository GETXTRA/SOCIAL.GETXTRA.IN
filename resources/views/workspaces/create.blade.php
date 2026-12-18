<x-layouts.guest :title="__('New workspace')">
    <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Create a workspace') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('Use one workspace per brand or client.') }}</p>
    <form method="POST" action="{{ route('workspaces.store') }}" class="mt-6 space-y-4">
        @csrf
        <x-field name="name" :label="__('Brand or business name')" required autofocus maxlength="100" />
        <button class="btn btn-primary w-full">{{ __('Create workspace') }}</button>
    </form>
    @if (auth()->user()->workspaces()->exists())
        <p class="mt-6 text-center text-sm"><a href="{{ route('dashboard') }}" class="text-brand-600 hover:underline dark:text-brand-400">{{ __('Back to dashboard') }}</a></p>
    @endif
    <form method="POST" action="{{ route('logout') }}" class="mt-3 text-center">
        @csrf
        <button class="text-sm text-slate-500 hover:underline">{{ __('Sign out') }}</button>
    </form>
</x-layouts.guest>
