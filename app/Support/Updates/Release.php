<?php

namespace App\Support\Updates;

/**
 * A published GitHub release that contains an installable update package.
 */
final class Release
{
    public function __construct(
        public readonly string $version,
        public readonly string $tag,
        public readonly string $name,
        public readonly string $notes,
        public readonly ?string $publishedAt,
        public readonly string $htmlUrl,
        public readonly string $assetApiUrl,
        public readonly int $assetSize,
        public readonly ?string $checksumApiUrl,
        public readonly ?string $assetDigest,
    ) {}

    /**
     * @param  array<string, mixed>  $data  GitHub "release" API payload
     */
    public static function fromGitHub(array $data, string $assetName): ?self
    {
        if (($data['draft'] ?? false) || ($data['prerelease'] ?? false)) {
            return null;
        }

        $assets = collect($data['assets'] ?? []);
        $asset = $assets->firstWhere('name', $assetName);
        $checksum = $assets->firstWhere('name', $assetName.'.sha256');

        if ($asset === null || empty($asset['url'])) {
            return null;
        }

        $tag = (string) ($data['tag_name'] ?? '');
        $version = ltrim($tag, 'vV');

        if (! preg_match('/^\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.\-]+)?$/', $version)) {
            return null;
        }

        $digest = $asset['digest'] ?? null;

        return new self(
            version: $version,
            tag: $tag,
            name: (string) ($data['name'] ?: $tag),
            notes: (string) ($data['body'] ?? ''),
            publishedAt: $data['published_at'] ?? null,
            htmlUrl: (string) ($data['html_url'] ?? ''),
            assetApiUrl: (string) $asset['url'],
            assetSize: (int) ($asset['size'] ?? 0),
            checksumApiUrl: $checksum['url'] ?? null,
            assetDigest: is_string($digest) && str_starts_with($digest, 'sha256:') ? strtolower(substr($digest, 7)) : null,
        );
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }

    public static function fromArray(array $data): self
    {
        return new self(...$data);
    }
}
