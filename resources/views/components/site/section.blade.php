@props(['title' => null, 'subtitle' => null, 'id' => null])
<section @if ($id) id="{{ $id }}" @endif {{ $attributes->merge(['class' => 'mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8']) }}>
    @if ($title)
        <div class="mx-auto mb-12 max-w-2xl text-center">
            <h2 class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl dark:text-white">{{ $title }}</h2>
            @if ($subtitle)
                <p class="mt-4 text-slate-600 dark:text-slate-400">{{ $subtitle }}</p>
            @endif
        </div>
    @endif
    {{ $slot }}
</section>
