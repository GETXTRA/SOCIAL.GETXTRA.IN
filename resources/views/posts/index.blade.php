<x-layouts.app :title="__('Posts')">
    <x-page-header :title="__('Posts')" :subtitle="__('Drafts, scheduled posts and publishing history.')">
        <a href="{{ route('posts.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> {{ __('New post') }}</a>
    </x-page-header>

    <form class="mb-4 flex flex-wrap items-center gap-2">
        <div class="flex flex-wrap gap-1 text-sm">
            @foreach (['' => __('All'), 'draft' => __('Drafts'), 'scheduled' => __('Scheduled'), 'publishing' => __('Publishing'), 'published' => __('Published'), 'partial' => __('Partly failed'), 'failed' => __('Failed')] as $value => $label)
                <a href="{{ route('posts.index', array_filter(['status' => $value, 'account' => $account])) }}" @class(['rounded-lg px-3 py-1.5', 'bg-brand-50 font-medium text-brand-700 dark:bg-brand-500/10 dark:text-brand-300' => ($status ?? '') === $value, 'text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800' => ($status ?? '') !== $value])>
                    {{ $label }} @if ($value && ($counts[$value] ?? 0)) <span class="text-xs opacity-70">{{ $counts[$value] }}</span> @endif
                </a>
            @endforeach
        </div>
        @if ($accounts->isNotEmpty())
            <input type="hidden" name="status" value="{{ $status }}">
            <select name="account" class="input !w-auto !py-1.5 text-sm" onchange="this.form.submit()" aria-label="{{ __('Account') }}">
                <option value="">{{ __('All accounts') }}</option>
                @foreach ($accounts as $a)
                    <option value="{{ $a->id }}" @selected((string) $account === (string) $a->id)>{{ $a->displayName() }}</option>
                @endforeach
            </select>
        @endif
    </form>

    <div class="space-y-3">
        @forelse ($posts as $post)
            <a href="{{ route('posts.show', $post) }}" class="card flex gap-4 p-4 transition hover:shadow-md">
                @php $thumb = $post->media->first(); @endphp
                @if ($thumb)
                    @if ($thumb->isImage())
                        <img src="{{ route('media.preview', $thumb) }}" alt="" class="size-16 shrink-0 rounded-lg object-cover" loading="lazy">
                    @else
                        <span class="flex size-16 shrink-0 items-center justify-center rounded-lg bg-slate-900 text-white"><x-icon name="play" /></span>
                    @endif
                @else
                    <span class="flex size-16 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-400 dark:bg-slate-800"><x-icon name="document" /></span>
                @endif
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-status-badge :status="$post->status" />
                        <span class="badge bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ __(ucfirst($post->kind)) }}</span>
                        @if ($post->recurrence !== 'none') <span class="badge bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300">↻ {{ __(ucfirst($post->recurrence)) }}</span> @endif
                        <span class="text-xs text-slate-500">
                            @if ($post->published_at) {{ __('Published') }} {{ $post->published_at->setTimezone(workspace()->timezone)->translatedFormat('d M, H:i') }}
                            @elseif ($post->scheduled_at) {{ $post->scheduled_at->setTimezone(workspace()->timezone)->translatedFormat('d M, H:i') }}
                            @else {{ __('Not scheduled') }} @endif
                        </span>
                    </div>
                    <p class="mt-1 truncate text-sm">{{ $post->excerpt(140) }}</p>
                    <div class="mt-2">@include('posts.partials.targets', ['post' => $post])</div>
                </div>
            </a>
        @empty
            <div class="card p-10 text-center text-sm text-slate-500">{{ __('No posts here yet.') }}</div>
        @endforelse
    </div>
    <div class="mt-6">{{ $posts->links() }}</div>
</x-layouts.app>
