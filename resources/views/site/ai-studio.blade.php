<x-layouts.site :title="__('AI Content Studio')">
    <x-site.hero :eyebrow="__('AI Content Studio')" :title="__('Your content team,')" :highlight="__('powered by AI')"
                 :subtitle="__('Write captions, scripts and replies that sound like your brand, in English, हिन्दी or Hinglish. Choose the AI provider you prefer.')">
        <a href="{{ route('register') }}" class="btn btn-primary px-6 py-3"><x-icon name="sparkles" class="size-4" /> {{ __('Try AI Studio') }}</a>
    </x-site.hero>

    <x-site.section>
        <x-site.feature-grid :items="[
            ['icon' => 'document', 'title' => __('Captions and rewrites'), 'text' => __('Generate captions for any post, or rewrite existing copy to be shorter, funnier or more professional.')],
            ['icon' => 'play', 'title' => __('Reels scripts'), 'text' => __('Hook, scenes, on-screen text and call to action, written for 15, 30 or 60-second Reels.')],
            ['icon' => 'search', 'title' => __('Hashtag research'), 'text' => __('Relevant hashtag sets mixing broad, niche and local tags for your industry and city.')],
            ['icon' => 'photo', 'title' => __('Images and video'), 'text' => __('Create post images and short videos from a prompt, then finish them in the built-in editor with your brand kit.')],
            ['icon' => 'calendar', 'title' => __('Festival and event posts'), 'text' => __('Ready-made ideas for Diwali, Holi, Eid, Independence Day, Navratri and more, planned ahead on your calendar.')],
            ['icon' => 'megaphone', 'title' => __('Product promotions'), 'text' => __('Turn a product link or WooCommerce item into a launch post, offer announcement or carousel.')],
            ['icon' => 'language', 'title' => __('Hindi, English and Hinglish'), 'text' => __('Write natively in each language, or translate a post while keeping its tone.')],
            ['icon' => 'user', 'title' => __('Brand voice'), 'text' => __('Save your tone, words to use and avoid, and custom instructions. Every generation follows them.')],
            ['icon' => 'server', 'title' => __('Multiple AI providers'), 'text' => __('Connect OpenAI, Google Gemini or Anthropic Claude, and choose the model per task.')],
        ]" />
    </x-site.section>

    <x-site.cta />
</x-layouts.site>
