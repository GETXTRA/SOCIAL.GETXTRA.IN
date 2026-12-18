<x-layouts.site :title="$post->title" :description="$post->excerpt">
    <article class="mx-auto max-w-3xl px-4 py-16 sm:px-6">
        <a href="{{ route('blog.index') }}" class="text-sm text-brand-600 hover:underline dark:text-brand-400">← {{ __('All posts') }}</a>
        <h1 class="mt-6 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl dark:text-white">{{ $post->title }}</h1>
        <p class="mt-3 text-sm text-slate-500">{{ $post->published_at->translatedFormat('d F Y') }} @if ($post->author) · {{ $post->author->name }} @endif</p>
        @if ($post->cover_image)
            <img src="{{ $post->cover_image }}" alt="" class="mt-8 w-full rounded-2xl">
        @endif
        {{-- Markdown is rendered with raw HTML stripped (see BlogPost::renderedBody). --}}
        <div class="prose-content mt-10">{!! $post->renderedBody() !!}</div>
    </article>

    @if ($related->isNotEmpty())
        <x-site.section :title="__('More from the blog')" class="!pt-0">
            <div class="grid gap-6 md:grid-cols-3">
                @foreach ($related as $item)
                    <a href="{{ route('blog.show', $item) }}" class="card p-5 hover:shadow-lg">
                        <h3 class="font-semibold text-slate-900 dark:text-white">{{ $item->title }}</h3>
                        <p class="mt-2 line-clamp-2 text-sm text-slate-600 dark:text-slate-400">{{ $item->excerpt }}</p>
                    </a>
                @endforeach
            </div>
        </x-site.section>
    @endif
</x-layouts.site>
