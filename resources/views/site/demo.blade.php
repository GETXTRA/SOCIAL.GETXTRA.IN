<x-layouts.site :title="__('Live Demo')">
    <x-site.hero :eyebrow="__('Live Demo')" :title="__('See SocialXTRA')" :highlight="__('in action')"
                 :subtitle="__('Book a free 30-minute walkthrough with our team. We will show you how SocialXTRA fits your brand or agency, and answer your questions.')" />

    <x-site.section class="!pt-0">
        <div class="grid gap-10 lg:grid-cols-2">
            <div class="space-y-4">
                @foreach ([
                    [__('Connect your accounts'), __('How linking Facebook Pages and Instagram accounts works, and which permissions are requested.')],
                    [__('Create with AI'), __('Generate a week of posts in your brand voice, in Hindi, English or Hinglish.')],
                    [__('Automate your inbox'), __('Set up keyword replies, comment-to-DM and business-hours messages.')],
                    [__('Measure results'), __('Read the analytics dashboard and export a client report.')],
                ] as $i => [$h, $t])
                    <div class="card flex gap-4 p-5">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 font-bold text-brand-700 dark:bg-brand-500/10 dark:text-brand-300">{{ $i + 1 }}</span>
                        <div>
                            <h3 class="font-semibold text-slate-900 dark:text-white">{{ $h }}</h3>
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ $t }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="card p-6 sm:p-8">
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Request a demo') }}</h2>
                @include('site.partials.contact-form', ['type' => 'demo'])
            </div>
        </div>
    </x-site.section>
</x-layouts.site>
