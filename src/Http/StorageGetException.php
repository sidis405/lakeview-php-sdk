<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

use RuntimeException;

final class StorageGetException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly ?int $status = null,
    ) {
        parent::__construct($message);
    }

    /** Null when no response arrived (transport fault or timeout). */
    public function status(): ?int
    {
        return $this->status;
    }

    public function isRetryable(): bool
    {
        if ($this->status === null) {
            return true;
        }

        return $this->status >= 500 || $this->status === 408 || $this->status === 429;
    }

    /**
     * R2 and S3 answer an expired signature with 403. Every 403 counts as expired, permission
     * errors included: the downloader re-fetches only a few times per object, so a real
     * permission error still fails soon.
     */
    public function isExpired(): bool
    {
        return $this->status === 403;
    }
}
