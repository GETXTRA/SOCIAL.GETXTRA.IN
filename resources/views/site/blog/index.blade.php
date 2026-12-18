<x-layouts.site :title="__('Blog')">
    <x-site.hero :eyebrow="__('Blog')" :title="__('Ideas for growing')" :highlight="__('on social media')"
                 :subtitle="__('Guides, playbooks and product news from the SocialXTRA team.')" />

    <x-site.section class="!pt-0">
        @if ($posts->isEmpty())
            <p class="text-center text-slate-500">{{ __('No posts yet. Check back soon.') }}</p>
        @else
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $post)
                    <a href="{{ route('blog.show', $post) }}" class="card group overflow-hidden transition hover:-translate-y-0.5 hover:shadow-lg">
                        @if ($post->cover_image)
                            <img src="{{ $post->cover_image }}" alt="" class="aspect-video w-full object-cover" loading="lazy">
                        @else
                            <div class="aspect-video bg-linear-to-br from-brand-500 to-accent-500"></div>
                        @endif
                        <div class="p-5">
                            <p class="text-xs text-slate-500">{{ $post->published_at->translatedFormat('d M Y') }}</p>
                            <h2 class="mt-2 font-semibold text-slate-900 group-hover:text-brand-600 dark:text-white">{{ $post->title }}</h2>
                            <p class="mt-2 line-clamp-3 text-sm text-slate-600 dark:text-slate-400">{{ $post->excerpt }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
            <div class="mt-10">{{ $posts->links() }}</div>
        @endif
    </x-site.section>
</x-layouts.site>
