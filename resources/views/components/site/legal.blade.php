@props(['title', 'updated' => '2025-01-01'])
<x-layouts.site :title="$title">
    <article class="mx-auto max-w-3xl px-4 py-16 sm:px-6">
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl dark:text-white">{{ $title }}</h1>
        <p class="mt-3 text-sm text-slate-500">{{ __('Last updated: :date', ['date' => \Illuminate\Support\Carbon::parse($updated)->translatedFormat('d F Y')]) }}</p>
        <div class="prose-content mt-10">{{ $slot }}</div>
    </article>
</x-layouts.site>
