<?php

namespace App\Services\Meta;

use RuntimeException;

class GraphException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $graphCode = 0,
        public readonly ?int $subcode = null,
        public readonly int $httpStatus = 0,
        public readonly bool $metaTransient = false,
    ) {
        parent::__construct($message, $graphCode);
    }

    /** Token expired, revoked, or the user changed their password. */
    public function isAuthError(): bool
    {
        return in_array($this->graphCode, [102, 190], true);
    }

    /** Temporary problems worth retrying: rate limits, Meta outages, network. */
    public function isTransient(): bool
    {
        return $this->metaTransient
            || in_array($this->graphCode, [1, 2, 4, 17, 32, 341, 613, 80001], true)
            || $this->httpStatus >= 500
            || $this->httpStatus === 0;
    }
}
