@props(['items', 'cols' => 'lg:grid-cols-3'])
<div class="grid gap-6 sm:grid-cols-2 {{ $cols }}">
    @foreach ($items as $item)
        <div class="card p-6 transition hover:-translate-y-0.5 hover:shadow-lg">
            <div class="flex items-start justify-between">
                <span class="inline-flex rounded-xl bg-linear-to-br from-brand-500 to-accent-500 p-2.5 text-white"><x-icon :name="$item['icon'] ?? 'sparkles'" class="size-5" /></span>
                @if (! empty($item['review']))
                    <span class="badge bg-amber-100 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300" title="{{ __('Requires Meta App Review approval for the listed permissions') }}">{{ __('Meta App Review') }}</span>
                @endif
            </div>
            <h3 class="mt-4 text-base font-semibold text-slate-900 dark:text-white">{{ $item['title'] }}</h3>
            <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-400">{{ $item['text'] }}</p>
        </div>
    @endforeach
</div>
