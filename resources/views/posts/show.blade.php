<x-layouts.app :title="__('Post')">
    <x-page-header :title="__(ucfirst($post->kind))" :subtitle="$post->scheduled_at ? __('Scheduled for :time', ['time' => $post->scheduled_at->copy()->setTimezone($tz)->translatedFormat('d M Y, H:i')]) : __('Not scheduled')">
        @if ($post->isEditable())
            <a href="{{ route('posts.edit', $post) }}" class="btn btn-primary">{{ __('Edit') }}</a>
        @endif
        @if (in_array($post->status, ['failed', 'partial'], true))
            <form method="POST" action="{{ route('posts.retry', $post) }}">@csrf <button class="btn btn-primary"><x-icon name="arrow-path" class="size-4" /> {{ __('Retry failed') }}</button></form>
        @endif
        <form method="POST" action="{{ route('posts.duplicate', $post) }}">@csrf <button class="btn btn-secondary">{{ __('Duplicate') }}</button></form>
        @if ($post->status !== 'publishing')
            <form method="POST" action="{{ route('posts.destroy', $post) }}" onsubmit="return confirm(@js(__('Delete this post from SocialXTRA? Published posts stay live on Facebook/Instagram.')))">
                @csrf @method('DELETE')
                <button class="btn btn-ghost text-rose-600">{{ __('Delete') }}</button>
            </form>
        @endif
    </x-page-header>

    @if ($post->status === 'publishing')
        {{-- Refresh while Meta processes the post --}}
        <div x-data x-init="setTimeout(() => location.reload(), 8000)" class="card mb-6 flex items-center gap-3 p-4 text-sm">
            <svg class="size-5 animate-spin text-brand-600" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3"/></svg>
            {{ __('Publishing… Videos can take a few minutes while Meta processes them. The cron job keeps this going even if you close the page.') }}
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card space-y-4 p-6 lg:col-span-2">
            @if ($post->media->isNotEmpty())
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($post->media as $item)
                        @if ($item->isImage())
                            <img src="{{ route('media.preview', $item) }}" alt="" class="aspect-square w-full rounded-xl object-cover">
                        @else
                            <video src="{{ route('media.preview', $item) }}" controls preload="metadata" class="aspect-square w-full rounded-xl bg-black"></video>
                        @endif
                    @endforeach
                </div>
            @endif
            <p class="text-sm whitespace-pre-line">{{ $post->caption ?: __('(no caption)') }}</p>
            @if ($post->link) <p class="text-sm"><a href="{{ $post->link }}" class="text-brand-600 underline" target="_blank" rel="noopener">{{ $post->link }}</a></p> @endif
            @if ($post->first_comment)
                <div class="rounded-xl bg-slate-50 p-3 text-sm dark:bg-slate-800/50"><p class="text-xs font-semibold text-slate-500">{{ __('First comment') }}</p><p class="whitespace-pre-line">{{ $post->first_comment }}</p></div>
            @endif
        </div>

        <div class="card p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-semibold">{{ __('Accounts') }}</h2>
                <x-status-badge :status="$post->status" />
            </div>
            <ul class="space-y-4">
                @forelse ($post->targets as $target)
                    <li class="text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex items-center gap-1.5 font-medium"><x-icon :name="$target->account?->platform ?? 'link'" class="size-4" /> {{ $target->account?->displayName() ?? __('Removed account') }}</span>
                            <x-status-badge :status="$target->status" />
                        </div>
                        @if ($target->permalink)
                            <a href="{{ $target->permalink }}" target="_blank" rel="noopener" class="text-xs text-brand-600 hover:underline">{{ __('View post') }} ↗</a>
                        @endif
                        @if ($target->published_at)
                            <p class="text-xs text-slate-500">{{ $target->published_at->copy()->setTimezone($tz)->translatedFormat('d M Y, H:i') }}</p>
                        @endif
                        @if ($target->error)
                            <p class="mt-1 text-xs text-rose-600">{{ $target->error }}</p>
                        @endif
                    </li>
                @empty
                    <li class="text-sm text-slate-500">{{ __('No accounts selected.') }}</li>
                @endforelse
            </ul>
            @if ($post->recurrence !== 'none')
                <p class="mt-6 border-t border-slate-200 pt-4 text-xs text-slate-500 dark:border-slate-800">↻ {{ __('Repeats :every', ['every' => __($post->recurrence)]) }}@if ($post->recurrence_until) {{ __('until :date', ['date' => $post->recurrence_until->translatedFormat('d M Y')]) }}@endif</p>
            @endif
        </div>
    </div>
</x-layouts.app>
