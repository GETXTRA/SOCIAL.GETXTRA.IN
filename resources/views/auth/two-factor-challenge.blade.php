<x-layouts.guest :title="__('Two-factor authentication')">
    <div x-data="{ recovery: {{ $errors->has('recovery_code') ? 'true' : 'false' }} }">
        <span class="flex size-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"><x-icon name="shield" class="size-6" /></span>
        <h1 class="mt-4 text-xl font-bold text-slate-900 dark:text-white">{{ __('Two-factor authentication') }}</h1>
        <p class="mt-1 text-sm text-slate-500" x-show="!recovery">{{ __('Enter the 6-digit code from your authenticator app.') }}</p>
        <p class="mt-1 text-sm text-slate-500" x-cloak x-show="recovery">{{ __('Enter one of your emergency recovery codes.') }}</p>

        <form method="POST" action="{{ route('two-factor.login') }}" class="mt-6 space-y-4">
            @csrf
            <div x-show="!recovery">
                <x-field name="code" :label="__('Code')" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" autofocus x-bind:disabled="recovery" />
            </div>
            <div x-cloak x-show="recovery">
                <x-field name="recovery_code" :label="__('Recovery code')" autocomplete="off" x-bind:disabled="!recovery" />
            </div>
            <button class="btn btn-primary w-full">{{ __('Verify') }}</button>
        </form>

        <button type="button" @click="recovery = !recovery" class="mt-4 w-full text-center text-sm text-brand-600 hover:underline dark:text-brand-400">
            <span x-show="!recovery">{{ __('Use a recovery code') }}</span>
            <span x-cloak x-show="recovery">{{ __('Use an authentication code') }}</span>
        </button>
    </div>
</x-layouts.guest>
