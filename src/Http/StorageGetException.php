<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

use RuntimeException;
use Throwable;

final class StorageGetException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly ?int $status = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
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
     * R2 and S3 answer an elapsed signature with 403. Every 403 counts, permission errors
     * included, because the downloader's re-fetch cap bounds the loop.
     */
    public function isExpired(): bool
    {
        return $this->status === 403;
    }
}
