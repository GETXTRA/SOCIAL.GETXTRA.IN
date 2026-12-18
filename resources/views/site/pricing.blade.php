<x-layouts.site :title="__('Pricing')">
    <x-site.hero :eyebrow="__('Pricing')" :title="__('Plans that grow with you')" :subtitle="__('Start free, upgrade when you are ready. Prices are in Indian Rupees and exclude GST.')" />

    <x-site.section class="!pt-0" x-data="{ yearly: false }">
        <div class="mb-10 flex items-center justify-center gap-3 text-sm">
            <span :class="yearly ? 'text-slate-400' : 'font-semibold'">{{ __('Monthly') }}</span>
            <button type="button" @click="yearly = !yearly" role="switch" :aria-checked="yearly.toString()" class="relative h-7 w-12 rounded-full bg-slate-200 transition dark:bg-slate-700" :class="{ '!bg-brand-600': yearly }">
                <span class="absolute top-1 left-1 size-5 rounded-full bg-white shadow transition" :class="{ 'translate-x-5': yearly }"></span>
            </button>
            <span :class="yearly ? 'font-semibold' : 'text-slate-400'">{{ __('Yearly') }} <span class="badge bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">{{ __('2 months free') }}</span></span>
        </div>

        @if ($plans->isEmpty())
            <p class="text-center text-slate-500">{{ __('Plans will be published soon.') }}</p>
        @else
            @include('site.partials.plans', ['plans' => $plans, 'period' => 'monthly'])
        @endif
    </x-site.section>

    <x-site.section :title="__('Pricing questions')">
        <div class="mx-auto max-w-3xl divide-y divide-slate-200 dark:divide-slate-800">
            @foreach ([
                [__('Do I need a credit card for the trial?'), __('No. You can explore every feature in your plan during the trial and add payment details only when you decide to continue.')],
                [__('Which payment methods do you accept?'), __('UPI, cards, net banking and wallets through Razorpay in India, and international cards through Stripe.')],
                [__('Can I change plans later?'), __('Yes. You can upgrade or downgrade at any time. Changes are prorated on your next invoice.')],
                [__('Do you offer refunds?'), __('Please see our Refund Policy for the details.')],
            ] as [$q, $a])
                <details class="group py-5">
                    <summary class="flex cursor-pointer list-none items-center justify-between font-medium text-slate-900 dark:text-white">{{ $q }} <x-icon name="chevron-down" class="size-4 transition group-open:rotate-180" /></summary>
                    <p class="mt-3 text-sm text-slate-600 dark:text-slate-400">{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </x-site.section>

    <x-site.cta />
</x-layouts.site>
