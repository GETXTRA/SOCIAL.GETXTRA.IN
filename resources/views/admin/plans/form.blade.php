<x-layouts.app :title="$plan->exists ? __('Edit plan') : __('New plan')">
    <x-page-header :title="$plan->exists ? __('Edit :name', ['name' => $plan->name]) : __('New plan')" />

    <form method="POST" action="{{ $plan->exists ? route('admin.plans.update', $plan) : route('admin.plans.store') }}" class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if ($plan->exists) @method('PUT') @endif

        <div class="card space-y-4 p-6 lg:col-span-2">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="name" :label="__('Name')" :value="$plan->name" required />
                <x-field name="slug" :label="__('Slug')" :value="$plan->slug" required />
            </div>
            <x-field name="description" :label="__('Short description')" :value="$plan->description" maxlength="255" />
            <div class="grid gap-4 sm:grid-cols-3">
                <x-field name="price_monthly" type="number" step="0.01" min="0" :label="__('Monthly price')" :value="$plan->price_monthly / 100" required />
                <x-field name="price_yearly" type="number" step="0.01" min="0" :label="__('Yearly price')" :value="$plan->price_yearly / 100" required />
                <div>
                    <label class="label" for="currency">{{ __('Currency') }}</label>
                    <select id="currency" name="currency" class="input">
                        @foreach (['INR', 'USD', 'EUR', 'GBP'] as $c)
                            <option value="{{ $c }}" @selected(old('currency', $plan->currency) === $c)>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="trial_days" type="number" min="0" max="365" :label="__('Free trial days')" :value="$plan->trial_days ?? 14" required />
                <x-field name="sort_order" type="number" min="0" :label="__('Sort order')" :value="$plan->sort_order ?? 0" required />
            </div>

            <h3 class="pt-2 font-semibold">{{ __('Usage limits') }}</h3>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach (config('socialxtra.plan_limits') as $key => $label)
                    <x-field :name="'limits['.$key.']'" type="number" min="-1" :label="__($label)" :value="old('limits.'.$key, $plan->limits[$key] ?? 0)" required id="limit-{{ $key }}" />
                @endforeach
            </div>
        </div>

        <div class="space-y-6">
            <div class="card space-y-3 p-6">
                <h3 class="font-semibold">{{ __('Features') }}</h3>
                @foreach (config('socialxtra.plan_features') as $key => $label)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="features[]" value="{{ $key }}" class="rounded border-slate-300 text-brand-600" @checked(in_array($key, old('features', $plan->features ?? [])))>
                        {{ __($label) }}
                    </label>
                @endforeach
            </div>
            <div class="card space-y-3 p-6">
                <h3 class="font-semibold">{{ __('Visibility') }}</h3>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="rounded border-slate-300 text-brand-600" @checked(old('is_active', $plan->is_active))> {{ __('Active (shown on Pricing)') }}</label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_featured" value="1" class="rounded border-slate-300 text-brand-600" @checked(old('is_featured', $plan->is_featured))> {{ __('Highlight as most popular') }}</label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_default" value="1" class="rounded border-slate-300 text-brand-600" @checked(old('is_default', $plan->is_default))> {{ __('Default plan for new sign-ups') }}</label>
            </div>
            <button class="btn btn-primary w-full">{{ __('Save plan') }}</button>
        </div>
    </form>
</x-layouts.app>
