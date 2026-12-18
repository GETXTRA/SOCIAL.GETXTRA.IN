<x-layouts.guest :title="__('Under maintenance')">
    <div class="text-center">
        <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-amber-100 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300"><x-icon name="cog" class="size-7" /></span>
        <h1 class="mt-4 text-xl font-bold text-slate-900 dark:text-white">{{ __('We’ll be right back') }}</h1>
        <p class="mt-2 text-sm text-slate-500">{{ $message ?: __('We are making some improvements. Please check back shortly.') }}</p>
    </div>
</x-layouts.guest>
