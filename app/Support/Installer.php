<?php

namespace App\Support;

class Installer
{
    public static function markerPath(): string
    {
        return storage_path('installed');
    }

    public static function isInstalled(): bool
    {
        return (bool) config('socialxtra.installed') || is_file(self::markerPath());
    }

    /**
     * Called from public/index.php before Laravel boots. On a fresh upload there
     * is no .env, so copy .env.example and generate an APP_KEY. This lets the
     * installer run on hosts without SSH access.
     */
    public static function bootstrapEnvironment(string $basePath): void
    {
        $env = $basePath.'/.env';
        $example = $basePath.'/.env.example';

        if (is_file($env) || ! is_file($example) || ! is_writable($basePath)) {
            return;
        }

        $contents = (string) file_get_contents($example);
        $key = 'base64:'.base64_encode(random_bytes(32));
        $contents = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY='.$key, $contents);

        @file_put_contents($env, $contents, LOCK_EX);
    }

    /**
     * @return array{php: array{required: string, current: string, ok: bool}, extensions: array<string, bool>, writable: array<string, bool>, ok: bool}
     */
    public static function requirements(): array
    {
        $required = config('socialxtra.requirements');

        $php = [
            'required' => $required['php'],
            'current' => PHP_VERSION,
            'ok' => version_compare(PHP_VERSION, $required['php'], '>='),
        ];

        $extensions = [];
        foreach ($required['extensions'] as $extension) {
            $extensions[$extension] = extension_loaded($extension);
        }

        $writable = [];
        foreach ($required['writable'] as $dir) {
            $writable[$dir] = is_writable(base_path($dir));
        }
        $writable['.env'] = is_writable(base_path('.env')) || (! file_exists(base_path('.env')) && is_writable(base_path()));

        return [
            'php' => $php,
            'extensions' => $extensions,
            'writable' => $writable,
            'ok' => $php['ok'] && ! in_array(false, $extensions, true) && ! in_array(false, $writable, true),
        ];
    }
}
