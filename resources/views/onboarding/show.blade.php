<x-layouts.guest :title="__('Set up your workspace')" width="max-w-2xl">
    <div x-data="{ step: 1, total: 3 }">
        <div class="mb-8">
            <div class="flex items-center justify-between text-xs font-medium text-slate-500">
                <span>{{ __('Step') }} <span x-text="step"></span> / <span x-text="total"></span></span>
                <span x-text="@js([__('Your business'), __('Brand voice'), __('Your goals')])[step - 1]"></span>
            </div>
            <div class="mt-2 h-1.5 rounded-full bg-slate-200 dark:bg-slate-800">
                <div class="h-1.5 rounded-full bg-linear-to-r from-brand-600 to-accent-500 transition-all" :style="`width: ${step / total * 100}%`"></div>
            </div>
        </div>

        <form method="POST" action="{{ route('onboarding.store') }}">
            @csrf

            <div x-show="step === 1" class="space-y-4">
                <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Tell us about your business') }}</h1>
                <x-field name="name" :label="__('Workspace name')" :value="$workspace->name" required maxlength="100" />
                <x-field name="industry" :label="__('Industry')" :value="$workspace->industry" maxlength="100" :placeholder="__('e.g. Restaurant, Coaching, Fashion, Real estate')" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="timezone">{{ __('Time zone') }}</label>
                        <select id="timezone" name="timezone" class="input">
                            @foreach ($timezones as $tz)
                                <option value="{{ $tz }}" @selected(old('timezone', $workspace->timezone) === $tz)>{{ $tz }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" for="default_language">{{ __('Main content language') }}</label>
                        <select id="default_language" name="default_language" class="input">
                            @foreach (['en' => 'English', 'hi' => 'हिन्दी (Hindi)', 'hinglish' => 'Hinglish'] as $code => $label)
                                <option value="{{ $code }}" @selected(old('default_language', $workspace->default_language) === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div x-cloak x-show="step === 2" class="space-y-4">
                <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('How does your brand sound?') }}</h1>
                <p class="text-sm text-slate-500">{{ __('The AI Content Studio uses this for every caption and reply. You can change it later.') }}</p>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($tones as $tone)
                        <label class="cursor-pointer">
                            <input type="radio" name="brand_tone" value="{{ $tone }}" class="peer sr-only" @checked(old('brand_tone', 'friendly') === $tone)>
                            <span class="block rounded-xl border border-slate-200 px-4 py-3 text-center text-sm font-medium peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-700 dark:border-slate-700 dark:peer-checked:bg-brand-500/10 dark:peer-checked:text-brand-300">{{ __(ucfirst($tone)) }}</span>
                        </label>
                    @endforeach
                </div>
                <x-field name="brand_description" type="textarea" :label="__('Describe your business in a sentence or two (optional)')" rows="3" maxlength="1000" :placeholder="__('e.g. Family-run sweet shop in Jaipur since 1985, known for ghewar and festive gift boxes.')" />
            </div>

            <div x-cloak x-show="step === 3" class="space-y-4">
                <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('What do you want to achieve?') }}</h1>
                <p class="text-sm text-slate-500">{{ __('Pick as many as you like.') }}</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($goals as $goal)
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 dark:border-slate-700 dark:has-[:checked]:bg-brand-500/10">
                            <input type="checkbox" name="goals[]" value="{{ $goal }}" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500" @checked(in_array($goal, old('goals', [])))>
                            {{ __(ucfirst(str_replace('_', ' ', $goal))) }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="mt-8 flex justify-between gap-3">
                <button type="button" class="btn btn-ghost" x-show="step > 1" @click="step--">{{ __('Back') }}</button>
                <span x-show="step === 1"></span>
                <button type="button" class="btn btn-primary" x-show="step < total" @click="step++">{{ __('Continue') }} <x-icon name="arrow-right" class="size-4" /></button>
                <button type="submit" class="btn btn-primary" x-cloak x-show="step === total">{{ __('Go to dashboard') }}</button>
            </div>
        </form>
    </div>
</x-layouts.guest>
