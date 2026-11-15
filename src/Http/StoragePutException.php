<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

use RuntimeException;

final class StoragePutException extends RuntimeException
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

    /** An expired presigned URL (403) is permanent here and fails fast. */
    public function isRetryable(): bool
    {
        if ($this->status === null) {
            return true;
        }

        return $this->status >= 500 || $this->status === 408 || $this->status === 429;
    }
}
