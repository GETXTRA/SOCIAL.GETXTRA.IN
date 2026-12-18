<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Platform-wide key/value settings managed from the Super Admin panel.
 * Secrets (SMTP password, API keys) are stored encrypted with APP_KEY.
 */
class Settings
{
    private const CACHE_KEY = 'socialxtra.settings';

    private ?array $loaded = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '' ? $all[$key] : $default;
    }

    public function bool(string $key, bool $default = false): bool
    {
        return filter_var($this->get($key, $default), FILTER_VALIDATE_BOOLEAN);
    }

    public function set(string $key, mixed $value, bool $encrypted = false): void
    {
        $stored = is_bool($value) ? ($value ? '1' : '0') : (is_array($value) ? json_encode($value) : $value);

        if ($encrypted && $stored !== null && $stored !== '') {
            $stored = Crypt::encryptString((string) $stored);
        }

        Setting::updateOrCreate(['key' => $key], ['value' => $stored, 'is_encrypted' => $encrypted]);

        $this->flush();
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  list<string>  $encryptedKeys
     */
    public function setMany(array $values, array $encryptedKeys = []): void
    {
        foreach ($values as $key => $value) {
            $this->set($key, $value, in_array($key, $encryptedKeys, true));
        }
    }

    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        try {
            if (! Installer::isInstalled()) {
                return $this->loaded = [];
            }

            return $this->loaded = Cache::rememberForever(self::CACHE_KEY, function () {
                if (! Schema::hasTable('settings')) {
                    return [];
                }

                return Setting::all()->mapWithKeys(function (Setting $setting) {
                    $value = $setting->value;

                    if ($setting->is_encrypted && $value !== null && $value !== '') {
                        try {
                            $value = Crypt::decryptString($value);
                        } catch (Throwable) {
                            $value = null; // APP_KEY changed; secret must be re-entered
                        }
                    }

                    return [$setting->key => $value];
                })->all();
            });
        } catch (Throwable) {
            return $this->loaded = [];
        }
    }

    public function flush(): void
    {
        $this->loaded = null;
        Cache::forget(self::CACHE_KEY);
    }
}
