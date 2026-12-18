<x-layouts.app :title="__('Blog')">
    <x-page-header :title="__('Blog posts')">
        <a href="{{ route('admin.blog.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> {{ __('New post') }}</a>
    </x-page-header>

    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Title') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($posts as $post)
                <tr>
                    <td><p class="font-medium">{{ $post->title }}</p><p class="text-xs text-slate-500">/blog/{{ $post->slug }}</p></td>
                    <td>
                        @if ($post->published_at && $post->published_at->isPast())
                            <x-status-badge status="active" /> <span class="text-xs text-slate-500">{{ $post->published_at->format('d M Y') }}</span>
                        @elseif ($post->published_at)
                            <x-status-badge status="pending" /> <span class="text-xs text-slate-500">{{ $post->published_at->format('d M Y H:i') }}</span>
                        @else
                            <x-status-badge status="draft" />
                        @endif
                    </td>
                    <td class="text-right whitespace-nowrap">
                        <a href="{{ route('admin.blog.edit', $post) }}" class="text-sm text-brand-600 hover:underline">{{ __('Edit') }}</a>
                        <form method="POST" action="{{ route('admin.blog.destroy', $post) }}" class="ml-3 inline" onsubmit="return confirm(@js(__('Delete this post?')))">
                            @csrf @method('DELETE')
                            <button class="text-sm text-rose-600 hover:underline">{{ __('Delete') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="py-10 text-center text-sm text-slate-500">{{ __('No posts yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $posts->links() }}</div>
</x-layouts.app>
