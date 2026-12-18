<x-layouts.site>
    <x-site.hero :eyebrow="__('Official Meta Graph API · Instagram & Facebook')"
                 :title="__('Create. Schedule.')" :highlight="__('Automate. Grow.')"
                 :subtitle="__('SocialXTRA is the AI social media automation and marketing platform for Indian businesses, creators and agencies. Plan content, publish Reels and carousels, reply to every DM and comment, and track what works, in English, Hindi or Hinglish.')">
        <a href="{{ route('register') }}" class="btn btn-primary px-6 py-3 text-base">{{ __('Start free trial') }} <x-icon name="arrow-right" class="size-4" /></a>
        <a href="{{ route('demo') }}" class="btn btn-secondary px-6 py-3 text-base"><x-icon name="play" class="size-4" /> {{ __('Watch the demo') }}</a>
    </x-site.hero>

    {{-- Product preview --}}
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <div class="card overflow-hidden p-2 shadow-2xl shadow-brand-600/10">
            <div class="flex items-center gap-1.5 border-b border-slate-200 px-3 py-2 dark:border-slate-800">
                <span class="size-3 rounded-full bg-rose-400"></span><span class="size-3 rounded-full bg-amber-400"></span><span class="size-3 rounded-full bg-emerald-400"></span>
                <span class="ml-3 text-xs text-slate-400">{{ parse_url($brand['website'], PHP_URL_HOST) }}/dashboard</span>
            </div>
            <div class="grid gap-4 p-4 md:grid-cols-[180px_1fr]">
                <div class="hidden space-y-2 md:block">
                    @foreach ([['home', __('Dashboard')], ['calendar', __('Calendar')], ['sparkles', __('AI Studio')], ['chat', __('Inbox')], ['bolt', __('Automations')], ['chart', __('Analytics')]] as [$i, $l])
                        <div @class(['flex items-center gap-2 rounded-lg px-3 py-2 text-xs', 'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300' => $loop->first, 'text-slate-500' => ! $loop->first])><x-icon :name="$i" class="size-4" /> {{ $l }}</div>
                    @endforeach
                </div>
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                        @foreach ([__('Scheduled posts'), __('Messages handled'), __('Automations'), __('Connected accounts')] as $label)
                            <div class="rounded-xl border border-slate-200 p-3 dark:border-slate-800">
                                <p class="text-[11px] text-slate-500">{{ $label }}</p>
                                <div class="mt-2 h-5 w-16 rounded bg-slate-200 dark:bg-slate-800"></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="grid gap-3 lg:grid-cols-3">
                        <div class="rounded-xl border border-slate-200 p-4 lg:col-span-2 dark:border-slate-800">
                            <p class="text-xs font-semibold">{{ __('Content calendar') }}</p>
                            <div class="mt-3 grid grid-cols-7 gap-1.5">
                                @for ($d = 1; $d <= 21; $d++)
                                    <div class="aspect-square rounded-md {{ in_array($d, [2, 5, 6, 9, 12, 15, 16, 19]) ? 'bg-linear-to-br from-brand-400 to-accent-500 opacity-80' : 'bg-slate-100 dark:bg-slate-800' }}"></div>
                                @endfor
                            </div>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                            <p class="text-xs font-semibold">{{ __('AI caption') }}</p>
                            <div class="mt-3 space-y-2">
                                <div class="h-2 rounded bg-slate-200 dark:bg-slate-800"></div>
                                <div class="h-2 w-5/6 rounded bg-slate-200 dark:bg-slate-800"></div>
                                <div class="h-2 w-4/6 rounded bg-slate-200 dark:bg-slate-800"></div>
                                <p class="pt-2 text-[11px] text-brand-600 dark:text-brand-400">#diwalisale #festiveoffers</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <p class="mt-3 text-center text-xs text-slate-400">{{ __('Illustration of the SocialXTRA dashboard.') }}</p>
    </div>

    <x-site.section :title="__('Everything you need to run Instagram and Facebook')" :subtitle="__('One workspace for content, conversations, automation and growth.')">
        <x-site.feature-grid :items="[
            ['icon' => 'calendar', 'title' => __('Plan and publish'), 'text' => __('Schedule photos, videos, Reels, carousels and Stories across many accounts with a drag-and-drop calendar, approvals and automatic retries.')],
            ['icon' => 'sparkles', 'title' => __('AI Content Studio'), 'text' => __('Generate captions, hashtags, Reels scripts, festival posts and product promos in English, Hindi and Hinglish, in your brand voice.')],
            ['icon' => 'chat', 'title' => __('Unified inbox'), 'text' => __('Reply to Instagram and Messenger DMs and comments in one place, with AI suggestions, keyword auto-replies and human handover.')],
            ['icon' => 'bolt', 'title' => __('Workflow automation'), 'text' => __('Trigger posts from RSS, WordPress, WooCommerce and webhooks. Build workflows visually with triggers, conditions, delays and actions.')],
            ['icon' => 'chart', 'title' => __('Analytics and reports'), 'text' => __('Track followers, reach, engagement and Reels performance, find your best posting time and export PDF or CSV reports.')],
            ['icon' => 'users', 'title' => __('Built for teams and agencies'), 'text' => __('Multiple workspaces, role-based access, approval flows, audit logs and white-label branding for client work.')],
        ]" />
    </x-site.section>

    <x-site.section :title="__('How it works')">
        <div class="grid gap-8 md:grid-cols-3">
            @foreach ([
                [__('Connect'), __('Sign in with Facebook to link your Pages and Instagram professional accounts. We only request the permissions each feature needs.')],
                [__('Create'), __('Use AI to draft posts and replies in your brand voice, then schedule them on the calendar or send them for approval.')],
                [__('Automate and grow'), __('Let automations handle routine replies and recurring posts while analytics show you what to do next.')],
            ] as $i => [$heading, $text])
                <div class="text-center">
                    <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-linear-to-br from-brand-500 to-accent-500 text-lg font-bold text-white">{{ $i + 1 }}</span>
                    <h3 class="mt-4 text-lg font-semibold text-slate-900 dark:text-white">{{ $heading }}</h3>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </x-site.section>

    <x-site.section>
        <div class="card grid items-center gap-8 p-8 md:grid-cols-[auto_1fr]">
            <span class="mx-auto rounded-2xl bg-emerald-100 p-4 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"><x-icon name="shield" class="size-10" /></span>
            <div>
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Growth that follows the rules') }}</h2>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ __('SocialXTRA uses only the official Meta Graph API and approved permissions. We never sell fake followers, automate likes, scrape private data or send spam. Access tokens are encrypted, and you can disconnect accounts and delete your data at any time.') }}</p>
            </div>
        </div>
    </x-site.section>

    @if ($plans->isNotEmpty())
        <x-site.section :title="__('Simple pricing')" :subtitle="__('Every plan starts with a free trial.')">
            @include('site.partials.plans', ['plans' => $plans, 'period' => 'monthly'])
            <p class="mt-6 text-center"><a href="{{ route('pricing') }}" class="text-sm font-semibold text-brand-600 hover:underline dark:text-brand-400">{{ __('Compare all plans') }} <x-icon name="arrow-right" class="inline size-4" /></a></p>
        </x-site.section>
    @endif

    <x-site.cta />
</x-layouts.site>
