@props(['eyebrow' => null, 'title', 'highlight' => null, 'subtitle' => null])
<section class="relative overflow-hidden">
    <div class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top,_var(--color-brand-100),_transparent_60%)] dark:bg-[radial-gradient(ellipse_at_top,_rgba(99,102,241,0.18),_transparent_60%)]"></div>
    <div class="mx-auto max-w-4xl px-4 pt-20 pb-14 text-center sm:px-6 lg:pt-28">
        @if ($eyebrow)
            <p class="mb-4 inline-flex items-center gap-2 rounded-full border border-brand-200 bg-brand-50 px-4 py-1 text-xs font-semibold text-brand-700 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300">{{ $eyebrow }}</p>
        @endif
        <h1 class="text-4xl font-extrabold tracking-tight text-slate-900 sm:text-5xl lg:text-6xl dark:text-white">{{ $title }}@if ($highlight)<br><span class="gradient-text">{{ $highlight }}</span>@endif</h1>
        @if ($subtitle)
            <p class="mx-auto mt-6 max-w-2xl text-lg text-slate-600 dark:text-slate-400">{{ $subtitle }}</p>
        @endif
        @if (trim($slot))
            <div class="mt-10 flex flex-wrap justify-center gap-3">{{ $slot }}</div>
        @endif
    </div>
</section>
