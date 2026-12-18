<x-layouts.site :title="__('Integrations')">
    <x-site.hero :eyebrow="__('Integrations')" :title="__('Connect the tools')" :highlight="__('you already use')"
                 :subtitle="__('Publish from your website, store and feeds automatically, or build your own integration on our REST API and webhooks.')" />

    <x-site.section>
        <x-site.feature-grid :items="[
            ['icon' => 'instagram', 'title' => 'Instagram', 'text' => __('Business and Creator accounts via the Instagram Graph API.'), 'review' => true],
            ['icon' => 'facebook', 'title' => 'Facebook Pages', 'text' => __('Publishing, Messenger, comments and insights via the Facebook Graph API.'), 'review' => true],
            ['icon' => 'whatsapp', 'title' => 'WhatsApp Business', 'text' => __('Click-to-WhatsApp ads and follow-ups via the WhatsApp Business Platform.'), 'review' => true],
            ['icon' => 'globe', 'title' => 'WordPress', 'text' => __('Share new blog posts automatically with our WordPress plugin.')],
            ['icon' => 'credit-card', 'title' => 'WooCommerce', 'text' => __('Promote new products, price drops and offers automatically.')],
            ['icon' => 'link', 'title' => __('RSS feeds'), 'text' => __('Turn any RSS feed into scheduled posts, including job and exam update sites.')],
            ['icon' => 'server', 'title' => __('Custom PHP websites'), 'text' => __('A drop-in PHP snippet sends new content to SocialXTRA.')],
            ['icon' => 'bolt', 'title' => __('REST API and webhooks'), 'text' => __('Create posts and receive events from your own systems.')],
            ['icon' => 'sparkles', 'title' => 'OpenAI · Gemini · Claude', 'text' => __('Bring your preferred AI provider for content generation.')],
            ['icon' => 'credit-card', 'title' => 'Razorpay · Stripe', 'text' => __('Subscription billing in INR and international currencies.')],
        ]" />
        <p class="mt-8 text-center text-sm text-slate-500">{{ __('Integrations are rolling out in phases. Contact us if you need one early.') }}</p>
    </x-site.section>

    <x-site.cta />
</x-layouts.site>
