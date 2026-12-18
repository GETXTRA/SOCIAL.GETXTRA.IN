<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Product branding
    |--------------------------------------------------------------------------
    | Defaults shown everywhere. Super admins can override name and tagline
    | from Admin → Settings (stored in the settings table).
    */
    'brand' => [
        'name' => 'SocialXTRA',
        'title' => 'SocialXTRA – AI Social Media Automation & Marketing SaaS',
        'tagline' => 'Create. Schedule. Automate. Grow.',
        'developer' => 'GetXTRA',
        'website' => 'https://socialxtra.getxtra.in',
        'support_email' => 'support@getxtra.in',
    ],

    'version' => '0.1.0',

    /*
    | Installed flag. The web installer sets APP_INSTALLED=true and also writes
    | storage/installed as a fallback for hosts where .env is not writable later.
    */
    'installed' => (bool) env('APP_INSTALLED', false),

    'locales' => [
        'en' => 'English',
        'hi' => 'हिन्दी',
    ],

    'default_trial_days' => 14,

    /*
    | PHP requirements checked by the installer and the System Health page.
    */
    'requirements' => [
        'php' => '8.3.0',
        'extensions' => ['bcmath', 'ctype', 'curl', 'dom', 'fileinfo', 'gd', 'json', 'mbstring', 'openssl', 'pdo', 'pdo_mysql', 'tokenizer', 'xml', 'zip'],
        'writable' => ['storage', 'storage/app', 'storage/framework', 'storage/logs', 'bootstrap/cache'],
    ],

    /*
    | Workspace roles and their permissions. "owner" implicitly has everything.
    | Permissions for later phases are declared now so roles stay stable.
    */
    'roles' => [
        'owner' => ['*'],
        'admin' => [
            'workspace.update', 'team.manage', 'accounts.manage',
            'content.create', 'content.publish', 'content.approve',
            'ai.use', 'inbox.reply', 'automation.manage', 'analytics.view',
        ],
        'editor' => [
            'content.create', 'content.publish', 'ai.use', 'inbox.reply', 'analytics.view',
        ],
        'viewer' => [
            'analytics.view',
        ],
    ],

    'permissions' => [
        'workspace.update', 'workspace.delete', 'team.manage', 'billing.manage',
        'accounts.manage', 'content.create', 'content.publish', 'content.approve',
        'ai.use', 'inbox.reply', 'automation.manage', 'analytics.view',
    ],

    /*
    | Plan feature keys and limit keys understood by the app.
    */
    'plan_features' => [
        'ai_studio' => 'AI Content Studio',
        'inbox' => 'Unified Inbox & Auto Reply',
        'workflows' => 'Workflow Automation',
        'analytics' => 'Analytics & Reports',
        'approvals' => 'Post Approval System',
        'api' => 'REST API & Webhooks',
        'white_label' => 'White Label Branding',
        'custom_domain' => 'Custom Domain',
    ],

    'plan_limits' => [
        'social_accounts' => 'Social accounts',
        'team_members' => 'Team members',
        'scheduled_posts' => 'Scheduled posts / month',
        'ai_credits' => 'AI credits / month',
        'storage_mb' => 'Media storage (MB)',
    ],

];
