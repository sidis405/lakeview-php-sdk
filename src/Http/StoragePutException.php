<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

use Lakeview\Sdk\Upload\MultipartUploader;
use RuntimeException;
use Throwable;

/**
 * Raised when a part PUT to object storage fails.
 *
 * It carries the HTTP status the storage layer returned (or `null` when the
 * request never produced a response, e.g. a connection reset or timeout) so the
 * {@see MultipartUploader} can tell a transient failure
 * worth retrying from a permanent one (an expired presigned URL → 403) that
 * should fail fast.
 */
class StoragePutException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly ?int $status = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /**
     * The HTTP status storage returned, or `null` when no response was received
     * (transport-level fault or timeout).
     */
    public function status(): ?int
    {
        return $this->status;
    }

    /**
     * Whether a retry could plausibly recover. Transport faults and timeouts
     * (no status) are retryable, as are the API signalling it is overloaded
     * (429), the request timing out server-side (408), or a transient server
     * error (5xx). Any other 4xx is permanent and must fail fast.
     */
    public function isRetryable(): bool
    {
        if ($this->status === null) {
            return true;
        }

        return $this->status >= 500 || $this->status === 408 || $this->status === 429;
    }
}
