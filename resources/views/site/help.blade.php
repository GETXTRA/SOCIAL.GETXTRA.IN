<x-layouts.site :title="__('Help Center')">
    <div x-data="{ q: '' }">
        <x-site.hero :eyebrow="__('Help Center')" :title="__('How can we help?')">
            <div class="relative w-full max-w-xl">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
                <input x-model="q" type="search" placeholder="{{ __('Search articles…') }}" class="input !rounded-2xl !py-3.5 !pl-12 text-base">
            </div>
        </x-site.hero>

        <x-site.section class="!pt-0">
            <div class="grid gap-8 lg:grid-cols-2">
                @foreach ($articles as $category => $items)
                    <div x-show="!q || @js(mb_strtolower($category.' '.collect($items)->flatten()->implode(' '))).includes(q.toLowerCase())">
                        <h2 class="mb-3 text-lg font-semibold text-slate-900 dark:text-white">{{ $category }}</h2>
                        <div class="card divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach ($items as $question => $answer)
                                <details class="group px-5 py-4" x-show="!q || @js(mb_strtolower($question.' '.$answer)).includes(q.toLowerCase())">
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-medium">{{ $question }} <x-icon name="chevron-down" class="size-4 shrink-0 transition group-open:rotate-180" /></summary>
                                    <p class="mt-3 text-sm leading-6 text-slate-600 dark:text-slate-400">{{ $answer }}</p>
                                </details>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="mt-12 text-center text-sm text-slate-500">{{ __('Still stuck?') }} <a href="{{ route('contact') }}" class="font-semibold text-brand-600 hover:underline dark:text-brand-400">{{ __('Contact support') }}</a></p>
        </x-site.section>
    </div>
</x-layouts.site>
