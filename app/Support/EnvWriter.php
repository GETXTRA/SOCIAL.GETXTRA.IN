<?php

namespace App\Support;

use RuntimeException;

/**
 * Minimal, safe .env editor used by the web installer.
 */
class EnvWriter
{
    public function __construct(private readonly string $path) {}

    /**
     * @param  array<string, string|bool|int|null>  $values
     */
    public function set(array $values): void
    {
        $contents = is_file($this->path) ? (string) file_get_contents($this->path) : '';

        foreach ($values as $key => $value) {
            if (! preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) {
                throw new RuntimeException("Invalid environment key [$key].");
            }

            $line = $key.'='.self::format($value);
            $pattern = '/^'.preg_quote($key, '/').'=.*$/m';

            $contents = preg_match($pattern, $contents)
                ? preg_replace_callback($pattern, fn () => $line, $contents)
                : rtrim($contents, "\n")."\n".$line."\n";
        }

        if (@file_put_contents($this->path, $contents, LOCK_EX) === false) {
            throw new RuntimeException('Unable to write the .env file. Make sure it is writable.');
        }
    }

    public static function format(string|bool|int|null $value): string
    {
        if ($value === null) {
            return 'null';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        $value = (string) $value;

        // Reject newlines so a value can never inject an extra variable.
        $value = str_replace(["\r", "\n"], '', $value);

        if ($value === '' || preg_match('/[\s#"\'\\\\$=]/', $value)) {
            return '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value).'"';
        }

        return $value;
    }
}
