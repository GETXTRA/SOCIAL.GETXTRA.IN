<x-layouts.site :title="__('Instagram Automation')">
    <x-site.hero :eyebrow="__('Instagram Automation')" :title="__('Instagram on autopilot,')" :highlight="__('without breaking the rules')"
                 :subtitle="__('Schedule Reels, carousels and Stories, answer every DM and comment, and turn comments into conversations, all through the official Instagram Graph API.')">
        <a href="{{ route('register') }}" class="btn btn-primary px-6 py-3"><x-icon name="instagram" class="size-4" /> {{ __('Automate Instagram') }}</a>
    </x-site.hero>

    <x-site.section>
        <x-site.feature-grid :items="[
            ['icon' => 'calendar', 'title' => __('Reels, carousels and Stories'), 'text' => __('Publish or schedule every content type the API supports, with auto-resized media and first-comment hashtags.'), 'review' => true],
            ['icon' => 'chat', 'title' => __('DM inbox and AI replies'), 'text' => __('Answer DMs from one inbox. AI drafts replies in Hindi, English or Hinglish, and you can hand over to a human at any point.'), 'review' => true],
            ['icon' => 'bolt', 'title' => __('Comment-to-DM'), 'text' => __('When someone comments a keyword like “PRICE”, send them one private reply with the details, as Meta’s Private Replies API allows.'), 'review' => true],
            ['icon' => 'sparkles', 'title' => __('Keyword and FAQ auto-replies'), 'text' => __('Answer common questions instantly within the 24-hour messaging window, with business-hours rules and spam filtering.'), 'review' => true],
            ['icon' => 'chart', 'title' => __('Reels and post insights'), 'text' => __('See reach, plays, saves, shares and follower growth, and get AI recommendations on what to post next.'), 'review' => true],
            ['icon' => 'users', 'title' => __('Multiple accounts'), 'text' => __('Manage every Instagram professional account your Facebook Business has access to, with per-account team permissions.')],
        ]" />
    </x-site.section>

    <x-site.section :title="__('Requirements and Meta permissions')" :subtitle="__('An Instagram Business or Creator account linked to a Facebook Page is required. Personal Instagram accounts are not supported by the API.')">
        @include('site.partials.meta-permissions', ['platform' => 'instagram'])
    </x-site.section>

    <x-site.cta />
</x-layouts.site>
