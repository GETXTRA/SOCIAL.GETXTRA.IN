<?php

/*
|--------------------------------------------------------------------------
| Meta (Facebook / Instagram) permission map
|--------------------------------------------------------------------------
| Every Meta-powered feature, the Graph API permissions it needs, and
| whether Meta App Review (Advanced Access) is required before the feature
| works for people who are not admins/developers/testers of your Meta app.
|
| Used by the marketing pages, the admin Meta configuration screen and, from
| Phase 2, by the OAuth flow to request only what enabled features need.
| Login type: "Facebook Login for Business" with Instagram accounts linked
| to Facebook Pages.
*/

return [

    'graph_version' => env('META_GRAPH_VERSION', 'v23.0'),

    'features' => [
        'connect_accounts' => [
            'platform' => 'both',
            'label' => 'Connect Facebook Pages and Instagram accounts',
            'permissions' => ['pages_show_list', 'business_management', 'instagram_basic'],
            'app_review' => true,
            'phase' => 2,
        ],
        'facebook_publishing' => [
            'platform' => 'facebook',
            'label' => 'Publish and schedule Facebook Page posts, photos, videos and Reels',
            'permissions' => ['pages_manage_posts', 'pages_read_engagement'],
            'app_review' => true,
            'phase' => 2,
        ],
        'instagram_publishing' => [
            'platform' => 'instagram',
            'label' => 'Publish photos, videos, Reels, carousels and Stories to Instagram',
            'permissions' => ['instagram_basic', 'instagram_content_publish'],
            'app_review' => true,
            'phase' => 2,
            'note' => 'Instagram limits each account to 100 API-published posts per 24 hours. Stories publishing requires a Business account.',
        ],
        'facebook_inbox' => [
            'platform' => 'facebook',
            'label' => 'Messenger inbox, AI replies and auto-replies',
            'permissions' => ['pages_messaging', 'pages_manage_metadata'],
            'app_review' => true,
            'phase' => 4,
            'note' => 'Replies are allowed within 24 hours of the customer’s last message. Later messages need an approved message tag.',
        ],
        'instagram_inbox' => [
            'platform' => 'instagram',
            'label' => 'Instagram DM inbox, AI replies and auto-replies',
            'permissions' => ['instagram_manage_messages', 'pages_manage_metadata'],
            'app_review' => true,
            'phase' => 4,
            'note' => 'Same 24-hour messaging window as Messenger. Human agent replies can use the 7-day HUMAN_AGENT tag.',
        ],
        'comment_automation' => [
            'platform' => 'both',
            'label' => 'Comment replies, moderation and comment-to-DM',
            'permissions' => ['pages_manage_engagement', 'pages_read_user_content', 'instagram_manage_comments'],
            'app_review' => true,
            'phase' => 4,
            'note' => 'Comment-to-DM uses the Private Replies API: one private message per comment, within 7 days of the comment.',
        ],
        'insights' => [
            'platform' => 'both',
            'label' => 'Followers, reach, impressions, engagement and Reels analytics',
            'permissions' => ['read_insights', 'instagram_manage_insights'],
            'app_review' => true,
            'phase' => 6,
        ],
        'competitor_analysis' => [
            'platform' => 'instagram',
            'label' => 'Competitor benchmarks from public business profiles',
            'permissions' => ['instagram_basic'],
            'app_review' => true,
            'phase' => 8,
            'note' => 'Uses the Business Discovery API, which only returns public metrics of other Business/Creator accounts. No scraping.',
        ],
        'ads' => [
            'platform' => 'both',
            'label' => 'Meta Ads campaigns and Click-to-WhatsApp ads',
            'permissions' => ['ads_read', 'ads_management'],
            'app_review' => true,
            'phase' => 8,
            'note' => 'Also requires Meta Business Verification.',
        ],
        'whatsapp_followups' => [
            'platform' => 'whatsapp',
            'label' => 'WhatsApp follow-ups for Click-to-WhatsApp leads',
            'permissions' => ['whatsapp_business_messaging', 'whatsapp_business_management'],
            'app_review' => true,
            'phase' => 8,
            'note' => 'Free-form replies within 24 hours of the customer’s last message; after that only pre-approved template messages.',
        ],
    ],

    /*
    | Things SocialXTRA deliberately does not do, because Meta's Platform Terms
    | and Community Guidelines prohibit them.
    */
    'not_supported' => [
        'Buying or generating fake followers, likes or views',
        'Automated liking, following or unfollowing',
        'Scraping profiles, followers or private data',
        'Unsolicited bulk DMs or messages outside the permitted window',
        'Posting to personal Facebook profiles (the API only allows Pages)',
    ],

];
