<x-layouts.site :title="__('Facebook Automation')">
    <x-site.hero :eyebrow="__('Facebook Automation')" :title="__('Run every Facebook Page')" :highlight="__('from one place')"
                 :subtitle="__('Publish to many Pages at once, keep Messenger and comments under control, and track what drives results, using the official Facebook Graph API.')">
        <a href="{{ route('register') }}" class="btn btn-primary px-6 py-3"><x-icon name="facebook" class="size-4" /> {{ __('Automate Facebook') }}</a>
    </x-site.hero>

    <x-site.section>
        <x-site.feature-grid :items="[
            ['icon' => 'megaphone', 'title' => __('Multi-Page publishing'), 'text' => __('Post text, links, photos, videos and Reels to one Page or fifty, with per-Page captions and scheduling.'), 'review' => true],
            ['icon' => 'calendar', 'title' => __('Recurring and bulk scheduling'), 'text' => __('Upload a CSV or set posts to repeat weekly. Failed posts retry automatically and you get notified.'), 'review' => true],
            ['icon' => 'chat', 'title' => __('Messenger inbox'), 'text' => __('Welcome messages, FAQ answers, business-hours replies and AI drafts, with a clean handover to your team.'), 'review' => true],
            ['icon' => 'shield', 'title' => __('Comment moderation'), 'text' => __('Reply to, hide or flag comments automatically using keyword and spam rules you control.'), 'review' => true],
            ['icon' => 'chart', 'title' => __('Page insights'), 'text' => __('Reach, engagement and follower trends for every Page, with daily, weekly and monthly reports.'), 'review' => true],
            ['icon' => 'whatsapp', 'title' => __('Click-to-WhatsApp'), 'text' => __('Run Click-to-WhatsApp ads and follow up leads within WhatsApp’s permitted messaging windows.'), 'review' => true],
        ]" />
    </x-site.section>

    <x-site.section :title="__('Requirements and Meta permissions')" :subtitle="__('You need admin or editor access to the Facebook Pages you connect. Posting to personal profiles is not possible through the API.')">
        @include('site.partials.meta-permissions', ['platform' => 'facebook'])
    </x-site.section>

    <x-site.cta />
</x-layouts.site>
