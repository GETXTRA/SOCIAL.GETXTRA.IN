<x-layouts.app :title="__('Profile')">
    <x-page-header :title="__('Settings')" />
    @include('settings.nav')

    <div class="grid gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('settings.profile.update') }}" class="card space-y-4 p-6">
            @csrf @method('PUT')
            <h2 class="font-semibold">{{ __('Profile') }}</h2>
            <x-field name="name" :label="__('Name')" :value="$user->name" required />
            <x-field name="email" type="email" :label="__('Email')" :value="$user->email" required />
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="locale">{{ __('Language') }}</label>
                    <select id="locale" name="locale" class="input">
                        @foreach (config('socialxtra.locales') as $code => $label)
                            <option value="{{ $code }}" @selected($user->locale === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="theme">{{ __('Theme') }}</label>
                    <select id="theme" name="theme" class="input" @change="$store.theme.set($event.target.value)">
                        @foreach (['system' => __('System'), 'light' => __('Light'), 'dark' => __('Dark')] as $value => $label)
                            <option value="{{ $value }}" @selected($user->theme === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button class="btn btn-primary">{{ __('Save') }}</button>
        </form>

        <form method="POST" action="{{ route('settings.password.update') }}" class="card space-y-4 p-6">
            @csrf @method('PUT')
            <h2 class="font-semibold">{{ __('Change password') }}</h2>
            <x-field name="current_password" type="password" :label="__('Current password')" required autocomplete="current-password" />
            <x-field name="password" type="password" :label="__('New password')" required autocomplete="new-password" />
            <x-field name="password_confirmation" type="password" :label="__('Confirm new password')" required autocomplete="new-password" />
            <button class="btn btn-primary">{{ __('Update password') }}</button>
            <p class="text-xs text-slate-500">{{ __('Other devices will be signed out.') }}</p>
        </form>
    </div>

</x-layouts.app>
