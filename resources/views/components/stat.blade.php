@props(['label', 'value', 'icon' => 'chart', 'hint' => null])
<div class="card p-5">
    <div class="flex items-center justify-between">
        <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ $label }}</p>
        <span class="rounded-lg bg-brand-50 p-2 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"><x-icon :name="$icon" class="size-4" /></span>
    </div>
    <p class="mt-3 text-2xl font-bold text-slate-900 dark:text-white">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $hint }}</p>
    @endif
</div>
