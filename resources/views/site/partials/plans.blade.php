@php $cols = match (min($plans->count(), 4)) { 1 => 'lg:grid-cols-1', 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3', default => 'lg:grid-cols-4' }; @endphp
<div class="grid gap-6 md:grid-cols-2 {{ $cols }}">
    @foreach ($plans as $plan)
        <div @class(['card relative flex flex-col p-6', 'ring-2 ring-brand-500' => $plan->is_featured])>
            @if ($plan->is_featured)
                <span class="badge absolute -top-3 left-6 bg-linear-to-r from-brand-600 to-accent-500 text-white">{{ __('Most popular') }}</span>
            @endif
            <h3 class="text-lg font-semibold text-slate-900 dark:text-white">{{ $plan->name }}</h3>
            <p class="mt-1 min-h-10 text-sm text-slate-500 dark:text-slate-400">{{ $plan->description }}</p>
            <p class="mt-6">
                <span class="text-4xl font-extrabold text-slate-900 dark:text-white" x-text="typeof yearly !== 'undefined' && yearly ? @js($plan->formattedPrice('yearly')) : @js($plan->formattedPrice('monthly'))">{{ $plan->formattedPrice($period) }}</span>
                <span class="text-sm text-slate-500" x-text="typeof yearly !== 'undefined' && yearly ? @js(__('/year')) : @js(__('/month'))">{{ $period === 'yearly' ? __('/year') : __('/month') }}</span>
            </p>
            @if ($plan->trial_days > 0)
                <p class="mt-1 text-xs text-emerald-600 dark:text-emerald-400">{{ trans_choice('{1} :count-day free trial|[2,*] :count-day free trial', $plan->trial_days, ['count' => $plan->trial_days]) }}</p>
            @endif
            <ul class="mt-6 flex-1 space-y-3 text-sm">
                @foreach (config('socialxtra.plan_limits') as $key => $label)
                    @php $limit = $plan->limit($key); @endphp
                    <li class="flex items-center gap-2 text-slate-600 dark:text-slate-300">
                        <x-icon name="check" class="size-4 text-emerald-500" />
                        <span><strong class="text-slate-900 dark:text-white">{{ $limit === -1 ? __('Unlimited') : number_format($limit) }}</strong> {{ __($label) }}</span>
                    </li>
                @endforeach
                @foreach (config('socialxtra.plan_features') as $key => $label)
                    <li @class(['flex items-center gap-2', 'text-slate-600 dark:text-slate-300' => $plan->hasFeature($key), 'text-slate-400 line-through dark:text-slate-600' => ! $plan->hasFeature($key)])>
                        <x-icon :name="$plan->hasFeature($key) ? 'check' : 'x'" @class(['size-4', 'text-emerald-500' => $plan->hasFeature($key)]) />
                        {{ __($label) }}
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('register') }}" @class(['btn mt-8', 'btn-primary' => $plan->is_featured, 'btn-secondary' => ! $plan->is_featured])>{{ __('Start free trial') }}</a>
        </div>
    @endforeach
</div>
