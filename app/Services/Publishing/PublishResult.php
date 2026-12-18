<?php

namespace App\Services\Publishing;

final class PublishResult
{
    private function __construct(
        public readonly bool $done,
        public readonly ?string $remoteId = null,
        public readonly ?string $containerId = null,
        public readonly int $retryAfter = 0,
    ) {}

    public static function published(string $remoteId): self
    {
        return new self(true, remoteId: $remoteId);
    }

    /** Meta is still processing; check again after $seconds. */
    public static function processing(string $containerId, int $seconds = 30): self
    {
        return new self(false, containerId: $containerId, retryAfter: $seconds);
    }
}
