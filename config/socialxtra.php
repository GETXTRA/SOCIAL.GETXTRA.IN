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

    /*
    | Bump this for every release. The release workflow refuses to publish a
    | tag that does not match it, and the updater compares against it.
    */
    'version' => '0.2.0',

    /*
    | Software updates are installed from GitHub Releases of this repository.
    | Super admins can change it (and add a token for private repos) in
    | Admin → Updates.
    */
    'updates' => [
        'repository' => env('UPDATE_REPOSITORY', 'GETXTRA/SOCIAL.GETXTRA.IN'),
        'asset' => 'socialxtra-cpanel.zip',
    ],

    /*
    | Installed flag. The web installer sets APP_INSTALLED=true and also writes
    | storage/installed as a fallback for hosts where .env is not writable later.
    */
    'installed' => (bool) env('APP_INSTALLED', false),

    'locales' => [
        'en' => 'English',
        'hi' => 'हिन्दी',
    ],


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
        'workspace.update', 'workspace.delete', 'team.manage',
        'accounts.manage', 'content.create', 'content.publish', 'content.approve',
        'ai.use', 'inbox.reply', 'automation.manage', 'analytics.view',
    ],


];
