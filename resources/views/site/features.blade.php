<x-layouts.site :title="__('Features')">
    <x-site.hero :eyebrow="__('Features')" :title="__('One platform for')" :highlight="__('social media growth')"
                 :subtitle="__('Everything SocialXTRA does, from planning your first post to reporting on your hundredth campaign.')" />

    @foreach ([
        [__('Content publishing'), [
            ['icon' => 'calendar', 'title' => __('Drag-and-drop calendar'), 'text' => __('See every scheduled post across accounts and move them with a drag.')],
            ['icon' => 'megaphone', 'title' => __('Every format'), 'text' => __('Photos, videos, Reels, Stories and carousels for Instagram and Facebook.')],
            ['icon' => 'check-circle', 'title' => __('Drafts and approvals'), 'text' => __('Keep drafts, send posts for approval and track who approved what.')],
            ['icon' => 'clock', 'title' => __('Bulk and recurring'), 'text' => __('Schedule hundreds of posts from a CSV or repeat evergreen posts on a cycle.')],
            ['icon' => 'bolt', 'title' => __('Retry and history'), 'text' => __('Automatic retries for failed posts and a full publishing history.')],
            ['icon' => 'photo', 'title' => __('Media library'), 'text' => __('Store, edit, resize and watermark your images and videos in one place.')],
        ]],
        [__('Messaging and automation'), [
            ['icon' => 'chat', 'title' => __('Unified inbox'), 'text' => __('Instagram DMs, Messenger and comments together, with full conversation history.')],
            ['icon' => 'sparkles', 'title' => __('AI and keyword replies'), 'text' => __('Instant answers to FAQs and AI-drafted replies, within Meta’s messaging rules.')],
            ['icon' => 'shield', 'title' => __('Spam detection'), 'text' => __('Filter spam comments and messages before they reach your team.')],
            ['icon' => 'bolt', 'title' => __('Visual workflow builder'), 'text' => __('Triggers, conditions, delays and actions on a drag-and-drop canvas.')],
            ['icon' => 'link', 'title' => __('RSS, webhooks and websites'), 'text' => __('Share new blog posts, products and updates from your site automatically.')],
            ['icon' => 'document', 'title' => __('Execution logs'), 'text' => __('See every automation run, what it did and why.')],
        ]],
        [__('Marketing and analytics'), [
            ['icon' => 'users', 'title' => __('Lead CRM'), 'text' => __('Capture leads from comments and DMs, tag them and follow up.')],
            ['icon' => 'whatsapp', 'title' => __('Click-to-WhatsApp'), 'text' => __('Connect Meta ads to WhatsApp conversations.')],
            ['icon' => 'link', 'title' => __('UTM builder'), 'text' => __('Tag every link so you know which posts drive sales.')],
            ['icon' => 'chart', 'title' => __('Performance analytics'), 'text' => __('Followers, reach, impressions, engagement and Reels metrics.')],
            ['icon' => 'clock', 'title' => __('Best time to post'), 'text' => __('Recommendations based on when your audience is active.')],
            ['icon' => 'document', 'title' => __('PDF and CSV reports'), 'text' => __('Scheduled daily, weekly and monthly reports for you or your clients.')],
        ]],
        [__('Teams, security and SaaS'), [
            ['icon' => 'building', 'title' => __('Workspaces'), 'text' => __('Separate workspaces for each brand or client, with fast switching.')],
            ['icon' => 'users', 'title' => __('Roles and permissions'), 'text' => __('Owner, admin, editor and viewer roles for every workspace.')],
            ['icon' => 'lock', 'title' => __('Two-factor authentication'), 'text' => __('Protect accounts with an authenticator app and recovery codes.')],
            ['icon' => 'shield', 'title' => __('Audit logs'), 'text' => __('A record of every sign-in and important change.')],
            ['icon' => 'globe', 'title' => __('White label'), 'text' => __('Your logo, colours and custom domain for agency clients.')],
            ['icon' => 'language', 'title' => __('Multilingual'), 'text' => __('Use the app in English or Hindi.')],
        ]],
    ] as [$heading, $items])
        <x-site.section :title="$heading">
            <x-site.feature-grid :items="$items" />
        </x-site.section>
    @endforeach

    <x-site.cta />
</x-layouts.site>
