<?php

use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use App\Support\Settings;

if (! function_exists('settings')) {
    function settings(?string $key = null, mixed $default = null): mixed
    {
        $settings = app(Settings::class);

        return $key === null ? $settings : $settings->get($key, $default);
    }
}

if (! function_exists('brand')) {
    /**
     * Branding values with admin overrides applied.
     *
     * @return array{name: string, title: string, tagline: string, developer: string, website: string, support_email: string}
     */
    function brand(): array
    {
        $defaults = config('socialxtra.brand');
        $settings = app(Settings::class);

        return [
            'name' => $settings->get('brand.name', $defaults['name']),
            'title' => $settings->get('brand.title', $defaults['title']),
            'tagline' => $settings->get('brand.tagline', $defaults['tagline']),
            'developer' => $defaults['developer'],
            'website' => $defaults['website'],
            'support_email' => $settings->get('brand.support_email', $defaults['support_email']),
        ];
    }
}

if (! function_exists('workspace')) {
    function workspace(): ?Workspace
    {
        return app(CurrentWorkspace::class)->get();
    }
}
