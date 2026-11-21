<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

/**
 * @internal
 */
trait HasStorageStatus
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

    /** A 5xx, 408, 429 or a failure with no response is worth another try. */
    public function isRetryable(): bool
    {
        if ($this->status === null) {
            return true;
        }

        return $this->status >= 500 || $this->status === 408 || $this->status === 429;
    }
}
