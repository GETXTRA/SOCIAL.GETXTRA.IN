<x-layouts.app :title="__('Workspace settings')">
    <x-page-header :title="__('Settings')" />
    @include('settings.nav')

    @php $canEdit = auth()->user()->can('workspace.update'); @endphp
    <form method="POST" action="{{ route('settings.workspace.update') }}" class="card max-w-3xl space-y-4 p-6">
        @csrf @method('PUT')
        <fieldset @disabled(! $canEdit) class="space-y-4">
            <h2 class="font-semibold">{{ __('Workspace') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="name" :label="__('Name')" :value="$workspace->name" required maxlength="100" />
                <x-field name="industry" :label="__('Industry')" :value="$workspace->industry" maxlength="100" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="timezone">{{ __('Time zone') }}</label>
                    <select id="timezone" name="timezone" class="input">
                        @foreach ($timezones as $tz)
                            <option value="{{ $tz }}" @selected($workspace->timezone === $tz)>{{ $tz }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="default_language">{{ __('Main content language') }}</label>
                    <select id="default_language" name="default_language" class="input">
                        @foreach (['en' => 'English', 'hi' => 'हिन्दी (Hindi)', 'hinglish' => 'Hinglish'] as $code => $label)
                            <option value="{{ $code }}" @selected($workspace->default_language === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <h2 class="pt-4 font-semibold">{{ __('Brand voice') }}</h2>
            <div>
                <label class="label" for="brand_tone">{{ __('Tone') }}</label>
                <select id="brand_tone" name="brand_tone" class="input">
                    @foreach ($tones as $tone)
                        <option value="{{ $tone }}" @selected($workspace->setting('brand_voice.tone') === $tone)>{{ __(ucfirst($tone)) }}</option>
                    @endforeach
                </select>
            </div>
            <x-field name="brand_description" type="textarea" :label="__('About your business')" :value="$workspace->setting('brand_voice.description')" rows="3" maxlength="1000" />

            @if ($canEdit)
                <button class="btn btn-primary">{{ __('Save') }}</button>
            @else
                <p class="text-sm text-slate-500">{{ __('Only owners and admins can change workspace settings.') }}</p>
            @endif
        </fieldset>
    </form>

    @can('workspace.delete')
        <form method="POST" action="{{ route('settings.workspace.destroy') }}" class="card mt-6 max-w-3xl space-y-4 border-rose-200 p-6 dark:border-rose-500/30"
              @submit="if (!confirm(@js(__('Delete this workspace and all its data?')))) $event.preventDefault()">
            @csrf @method('DELETE')
            <h2 class="font-semibold text-rose-600">{{ __('Delete workspace') }}</h2>
            <p class="text-sm text-slate-500">{{ __('Deletes the workspace, its team access and all its content. This cannot be undone.') }}</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="confirm_name" :label="__('Type the workspace name')" :placeholder="$workspace->name" required autocomplete="off" />
                <x-field name="password" type="password" :label="__('Your password')" required autocomplete="current-password" />
            </div>
            <button class="btn btn-danger">{{ __('Delete workspace') }}</button>
        </form>
    @endcan
</x-layouts.app>
