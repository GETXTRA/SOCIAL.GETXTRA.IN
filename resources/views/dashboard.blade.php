<x-layouts.app :title="__('Dashboard')">
    <x-page-header :title="__('Hello, :name', ['name' => explode(' ', auth()->user()->name)[0]])" :subtitle="$workspace->name">
        <button type="button" class="btn btn-secondary" @click="$dispatch('start-tour')"><x-icon name="play" class="size-4" /> {{ __('Take the tour') }}</button>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" id="stats">
        <x-stat :label="__('Plan')" :value="$workspace->plan?->name ?? __('None')" icon="credit-card"
                :hint="$workspace->onTrial() ? trans_choice('{1} :count day left in trial|[2,*] :count days left in trial', $stats['trial_days'], ['count' => $stats['trial_days']]) : __(ucfirst(str_replace('_', ' ', $workspace->subscription_status)))" />
        <x-stat :label="__('Social accounts')" :value="'0 / '.($stats['accounts_limit'] === -1 ? '∞' : $stats['accounts_limit'])" icon="link" :hint="__('Connecting accounts arrives in Phase 2')" />
        <x-stat :label="__('Team members')" :value="$stats['members']" icon="users" />
        <x-stat :label="__('AI credits / month')" :value="$stats['ai_credits'] === -1 ? __('Unlimited') : number_format($stats['ai_credits'])" icon="sparkles" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="card p-6 lg:col-span-2" id="checklist">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold text-slate-900 dark:text-white">{{ __('Getting started') }}</h2>
                <span class="text-sm text-slate-500">{{ $progress }}%</span>
            </div>
            <div class="mt-3 h-2 rounded-full bg-slate-100 dark:bg-slate-800">
                <div class="h-2 rounded-full bg-linear-to-r from-brand-600 to-accent-500" style="width: {{ $progress }}%"></div>
            </div>
            <ul class="mt-6 space-y-3">
                @foreach ($checklist as $item)
                    <li class="flex items-center gap-3">
                        <span @class(['flex size-6 shrink-0 items-center justify-center rounded-full', 'bg-emerald-500 text-white' => $item['done'], 'border-2 border-slate-300 dark:border-slate-600' => ! $item['done']])>
                            @if ($item['done']) <x-icon name="check" class="size-3.5" /> @endif
                        </span>
                        <span @class(['flex-1 text-sm', 'text-slate-400 line-through' => $item['done']])>{{ $item['label'] }}</span>
                        @if (! empty($item['soon']))
                            <span class="badge bg-slate-100 text-slate-500 dark:bg-slate-800">{{ __('Soon') }}</span>
                        @elseif (! $item['done'] && $item['url'])
                            <a href="{{ $item['url'] }}" class="text-sm font-medium text-brand-600 hover:underline dark:text-brand-400">{{ __('Start') }} <x-icon name="arrow-right" class="inline size-4" /></a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="card p-6">
            <h2 class="font-semibold text-slate-900 dark:text-white">{{ __('Coming next') }}</h2>
            <ul class="mt-4 space-y-4 text-sm">
                @foreach ([
                    ['calendar', __('Publishing and calendar'), __('Connect Pages and Instagram, schedule every format.')],
                    ['sparkles', __('AI Content Studio'), __('Captions, hashtags and scripts in your brand voice.')],
                    ['chat', __('Unified inbox'), __('DMs and comments with AI replies.')],
                ] as [$icon, $heading, $text])
                    <li class="flex gap-3">
                        <span class="rounded-lg bg-brand-50 p-2 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"><x-icon :name="$icon" class="size-4" /></span>
                        <div>
                            <p class="font-medium text-slate-900 dark:text-white">{{ $heading }}</p>
                            <p class="text-slate-500">{{ $text }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <x-slot:after>
        {{-- Interactive product walkthrough --}}
        <div x-data="tour(@js([
                ['target' => '#main-nav', 'title' => __('Navigation'), 'text' => __('Everything lives here: calendar, AI Studio, inbox, automations and analytics. Collapse the sidebar with the button at the bottom.')],
                ['target' => '#search-button', 'title' => __('Quick search'), 'text' => __('Press Ctrl + K anywhere to jump to any page or setting.')],
                ['target' => '#notifications-bell', 'title' => __('Notifications'), 'text' => __('Publishing results, approvals and trial reminders appear here.')],
                ['target' => '#checklist', 'title' => __('Getting started'), 'text' => __('Follow this checklist to set up your workspace.')],
            ]), '{{ route('tour.complete') }}', @js($showTour))" x-cloak>
            <template x-if="active">
                <div class="fixed inset-0 z-[60]">
                    <div class="absolute rounded-xl ring-[9999px] ring-slate-900/60 transition-all duration-300" :style="`top:${box.top}px;left:${box.left}px;width:${box.width}px;height:${box.height}px`"></div>
                    <div class="card absolute w-80 p-5 transition-all duration-300"
                         :style="`top:${Math.min(box.top + box.height + 12, window.innerHeight - 200)}px;left:${Math.min(Math.max(box.left, 12), window.innerWidth - 332)}px`">
                        <p class="text-xs text-slate-500"><span x-text="index + 1"></span> / <span x-text="steps.length"></span></p>
                        <h3 class="mt-1 font-semibold text-slate-900 dark:text-white" x-text="step.title"></h3>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400" x-text="step.text"></p>
                        <div class="mt-4 flex items-center justify-between">
                            <button type="button" class="text-xs text-slate-500 hover:underline" @click="finish()">{{ __('Skip tour') }}</button>
                            <div class="flex gap-2">
                                <button type="button" class="btn btn-ghost !px-3 !py-1.5" x-show="index > 0" @click="prev()">{{ __('Back') }}</button>
                                <button type="button" class="btn btn-primary !px-3 !py-1.5" @click="next()" x-text="index === steps.length - 1 ? @js(__('Done')) : @js(__('Next'))"></button>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </x-slot:after>
</x-layouts.app>
