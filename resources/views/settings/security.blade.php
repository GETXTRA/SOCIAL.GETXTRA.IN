<x-layouts.app :title="__('Security')">
    <x-page-header :title="__('Settings')" />
    @include('settings.nav')

    <div class="card max-w-3xl p-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="font-semibold">{{ __('Two-factor authentication') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('Ask for a code from your authenticator app each time you sign in.') }}</p>
            </div>
            <x-status-badge :status="$user->hasTwoFactorEnabled() ? 'active' : ($pending ? 'pending' : 'off')" />
        </div>

        @if ($recoveryCodes)
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-500/30 dark:bg-amber-500/10" x-data="copy(@js(implode("\n", $recoveryCodes)))">
                <p class="text-sm font-semibold text-amber-800 dark:text-amber-300">{{ __('Save these recovery codes') }}</p>
                <p class="mt-1 text-xs text-amber-700 dark:text-amber-400">{{ __('Each code works once if you lose your phone. They will not be shown again.') }}</p>
                <div class="mt-3 grid grid-cols-2 gap-2 font-mono text-sm sm:grid-cols-4">
                    @foreach ($recoveryCodes as $code)
                        <span class="rounded bg-white px-2 py-1 text-center dark:bg-slate-900">{{ $code }}</span>
                    @endforeach
                </div>
                <button type="button" @click="copy()" class="btn btn-secondary mt-3 !py-1.5 text-xs"><span x-text="copied ? @js(__('Copied')) : @js(__('Copy codes'))"></span></button>
            </div>
        @endif

        @if ($user->hasTwoFactorEnabled())
            <div class="mt-6 grid gap-4 sm:grid-cols-2">
                <form method="POST" action="{{ route('settings.two-factor.codes') }}" class="space-y-3">
                    @csrf
                    <x-field name="password" type="password" :label="__('Password')" required id="codes-password" autocomplete="current-password" />
                    <button class="btn btn-secondary w-full">{{ __('New recovery codes') }}</button>
                </form>
                <form method="POST" action="{{ route('settings.two-factor.disable') }}" class="space-y-3">
                    @csrf @method('DELETE')
                    <x-field name="password" type="password" :label="__('Password')" required id="disable-password" autocomplete="current-password" />
                    <button class="btn btn-danger w-full">{{ __('Turn off two-factor') }}</button>
                </form>
            </div>
        @elseif ($pending)
            <div class="mt-6 grid gap-6 sm:grid-cols-[200px_1fr]">
                <div class="rounded-xl bg-white p-2" x-data="qrCode(@js($otpauth))"></div>
                <div>
                    <ol class="list-decimal space-y-1 pl-5 text-sm text-slate-600 dark:text-slate-400">
                        <li>{{ __('Open Google Authenticator, Microsoft Authenticator or a similar app.') }}</li>
                        <li>{{ __('Scan the QR code, or enter this key manually:') }}</li>
                    </ol>
                    <code class="mt-2 block rounded-lg bg-slate-100 px-3 py-2 font-mono text-sm break-all dark:bg-slate-800">{{ trim(chunk_split($secret, 4, ' ')) }}</code>
                    <form method="POST" action="{{ route('settings.two-factor.confirm') }}" class="mt-4 flex items-end gap-3">
                        @csrf
                        <x-field name="code" :label="__('6-digit code')" inputmode="numeric" autocomplete="one-time-code" required maxlength="7" class="flex-1" />
                        <button class="btn btn-primary">{{ __('Confirm') }}</button>
                    </form>
                </div>
            </div>
        @else
            <form method="POST" action="{{ route('settings.two-factor.enable') }}" class="mt-6 flex items-end gap-3">
                @csrf
                <x-field name="password" type="password" :label="__('Confirm your password')" required autocomplete="current-password" class="flex-1" />
                <button class="btn btn-primary">{{ __('Enable') }}</button>
            </form>
        @endif
    </div>
</x-layouts.app>
