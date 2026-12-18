<x-layouts.site :title="__('Contact')">
    <x-site.hero :eyebrow="__('Contact')" :title="__('We’d love to hear from you')"
                 :subtitle="__('Questions about features, pricing or partnerships? Send us a message and we will reply within one business day.')" />

    <x-site.section class="!pt-0">
        <div class="grid gap-10 lg:grid-cols-[1fr_2fr]">
            <div class="space-y-4">
                <div class="card p-5">
                    <x-icon name="mail" class="size-6 text-brand-600" />
                    <h3 class="mt-3 font-semibold">{{ __('Email') }}</h3>
                    <a href="mailto:{{ $brand['support_email'] }}" class="text-sm text-brand-600 hover:underline dark:text-brand-400">{{ $brand['support_email'] }}</a>
                </div>
                <div class="card p-5">
                    <x-icon name="question" class="size-6 text-brand-600" />
                    <h3 class="mt-3 font-semibold">{{ __('Help Center') }}</h3>
                    <a href="{{ route('help') }}" class="text-sm text-brand-600 hover:underline dark:text-brand-400">{{ __('Browse answers') }}</a>
                </div>
                <div class="card p-5">
                    <x-icon name="globe" class="size-6 text-brand-600" />
                    <h3 class="mt-3 font-semibold">{{ __('Website') }}</h3>
                    <a href="{{ $brand['website'] }}" class="text-sm text-brand-600 hover:underline dark:text-brand-400">{{ parse_url($brand['website'], PHP_URL_HOST) }}</a>
                </div>
            </div>
            <div class="card p-6 sm:p-8">
                <h2 class="text-lg font-semibold">{{ __('Send a message') }}</h2>
                @include('site.partials.contact-form', ['type' => 'contact'])
            </div>
        </div>
    </x-site.section>
</x-layouts.site>
