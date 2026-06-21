<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

use Lakeview\Sdk\Export\ExportDownloader;
use RuntimeException;
use Throwable;

/**
 * Raised when a presigned GET from object storage fails.
 *
 * It carries the HTTP status the storage layer returned (or `null` when the
 * request never produced a response, e.g. a connection reset or timeout) so the
 * {@see ExportDownloader} can distinguish a transient failure worth retrying
 * from an expired presigned URL (→ 403) that requires a manifest re-fetch.
 */
class StorageGetException extends RuntimeException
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
     * (no status) are retryable, as are server overload signals (429), server-side
     * timeouts (408), and transient server errors (5xx). Any other 4xx is
     * permanent and must fail fast or trigger a manifest re-fetch.
     */
    public function isRetryable(): bool
    {
        if ($this->status === null) {
            return true;
        }

        return $this->status >= 500 || $this->status === 408 || $this->status === 429;
    }

    /**
     * Whether the presigned URL has expired. R2 and S3 return a 403 when the
     * signature has elapsed, which the downloader interprets as a signal to
     * re-fetch the manifest for freshly signed URLs before retrying.
     *
     * Treating every 403 as expiry is intentionally broad — it also catches
     * permission errors — but the downloader's re-fetch cap bounds the loop so
     * a genuine 403 fails after at most MAX_REFETCHES_PER_OBJECT attempts.
     */
    public function isExpired(): bool
    {
        return $this->status === 403;
    }
}
