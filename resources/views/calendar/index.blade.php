<x-layouts.app :title="__('Calendar')">
    <x-page-header :title="$month->translatedFormat('F Y')" :subtitle="__('Drag a post to another day to reschedule it. Time zone: :tz', ['tz' => $tz])">
        <a href="{{ route('calendar.index', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}" class="btn btn-secondary" aria-label="{{ __('Previous month') }}">‹</a>
        <a href="{{ route('calendar.index') }}" class="btn btn-secondary">{{ __('Today') }}</a>
        <a href="{{ route('calendar.index', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" class="btn btn-secondary" aria-label="{{ __('Next month') }}">›</a>
        <a href="{{ route('posts.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> {{ __('New post') }}</a>
    </x-page-header>

    <div x-data="calendar('{{ url('calendar') }}')" class="grid gap-6 xl:grid-cols-[1fr_240px]">
        <div class="card overflow-hidden">
            <div class="grid grid-cols-7 border-b border-slate-200 text-center text-xs font-semibold text-slate-500 dark:border-slate-800">
                @foreach ([__('Mon'), __('Tue'), __('Wed'), __('Thu'), __('Fri'), __('Sat'), __('Sun')] as $name)
                    <div class="py-2">{{ $name }}</div>
                @endforeach
            </div>
            <div class="grid grid-cols-7">
                @foreach ($days as $day)
                    <div @dragover.prevent="hover = '{{ $day['date'] }}'" @dragleave="hover = null" @drop.prevent="drop('{{ $day['date'] }}')"
                         class="group relative min-h-24 border-r border-b border-slate-100 p-1 sm:min-h-32 sm:p-1.5 dark:border-slate-800"
                         :class="hover === '{{ $day['date'] }}' ? 'bg-brand-50 dark:bg-brand-500/10' : '{{ $day['inMonth'] ? '' : 'bg-slate-50/70 dark:bg-slate-900/40' }}'">
                        <div class="flex items-center justify-between">
                            <span @class(['flex size-6 items-center justify-center rounded-full text-xs', 'bg-brand-600 font-bold text-white' => $day['isToday'], 'text-slate-400' => ! $day['inMonth'], 'text-slate-600 dark:text-slate-300' => $day['inMonth'] && ! $day['isToday']])>{{ $day['number'] }}</span>
                            @unless ($day['isPast'])
                                <a href="{{ route('posts.create', ['date' => $day['date']]) }}" class="hidden text-slate-400 group-hover:block hover:text-brand-600" title="{{ __('New post on this day') }}"><x-icon name="plus" class="size-4" /></a>
                            @endunless
                        </div>
                        <div class="mt-1 space-y-1">
                            @foreach ($day['posts'] as $post)
                                @php
                                    $when = ($post->published_at ?? $post->scheduled_at)->copy()->setTimezone($tz);
                                    $tone = match ($post->status) {
                                        'published' => 'border-l-emerald-500', 'failed' => 'border-l-rose-500', 'partial' => 'border-l-amber-500',
                                        'draft' => 'border-l-slate-400 border-dashed', 'publishing' => 'border-l-amber-400', default => 'border-l-brand-500',
                                    };
                                @endphp
                                <a href="{{ route('posts.show', $post) }}"
                                   @if ($post->isEditable()) draggable="true" @dragstart="dragging = {{ $post->id }}" @dragend="dragging = null" @endif
                                   class="block truncate rounded border border-l-4 border-slate-200 bg-white px-1.5 py-0.5 text-[11px] shadow-sm hover:shadow dark:border-slate-700 dark:bg-slate-800 {{ $tone }} {{ $post->isEditable() ? 'cursor-grab' : '' }}"
                                   title="{{ $post->excerpt(200) }}">
                                    <span class="font-semibold">{{ $when->format('H:i') }}</span>
                                    @foreach ($post->targets->pluck('account.platform')->unique() as $platform)
                                        <x-icon :name="$platform" class="inline size-3" />
                                    @endforeach
                                    <span class="hidden sm:inline">{{ $post->excerpt(30) }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="space-y-4">
            <div class="card p-4">
                <h2 class="text-sm font-semibold">{{ __('Unscheduled drafts') }}</h2>
                <p class="mb-3 text-xs text-slate-500">{{ __('Drag onto a day to give it a date (10:00).') }}</p>
                <div class="space-y-2">
                    @forelse ($unscheduled as $draft)
                        <a href="{{ route('posts.edit', $draft) }}" draggable="true" @dragstart="dragging = {{ $draft->id }}" @dragend="dragging = null"
                           class="block cursor-grab truncate rounded-lg border border-dashed border-slate-300 px-2 py-1.5 text-xs dark:border-slate-700">{{ $draft->excerpt(40) }}</a>
                    @empty
                        <p class="text-xs text-slate-400">{{ __('None') }}</p>
                    @endforelse
                </div>
            </div>
            <div class="card space-y-1.5 p-4 text-xs text-slate-500">
                <p><span class="mr-1 inline-block size-2 rounded-full bg-brand-500"></span>{{ __('Scheduled') }}</p>
                <p><span class="mr-1 inline-block size-2 rounded-full bg-emerald-500"></span>{{ __('Published') }}</p>
                <p><span class="mr-1 inline-block size-2 rounded-full bg-amber-500"></span>{{ __('Publishing / partly failed') }}</p>
                <p><span class="mr-1 inline-block size-2 rounded-full bg-rose-500"></span>{{ __('Failed') }}</p>
                <p><span class="mr-1 inline-block size-2 rounded-full bg-slate-400"></span>{{ __('Draft') }}</p>
            </div>
        </div>

        <div x-cloak x-show="message" x-transition class="fixed right-4 bottom-4 z-50 rounded-xl bg-slate-900 px-4 py-3 text-sm text-white shadow-lg" x-text="message"></div>
    </div>
</x-layouts.app>
