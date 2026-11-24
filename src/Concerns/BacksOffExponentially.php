<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Closure;
use Lakeview\Sdk\Http\StorageGetException;
use Lakeview\Sdk\Http\StoragePutException;

/** Uploads and downloads retry a storage transfer through this one loop, so both give up after the same attempts. */
trait BacksOffExponentially
{
    use PausesWithJitter;

    private const int MAX_ATTEMPTS = 3;

    private const int RETRY_BASE_MS = 100;

    /**
     * @template T
     *
     * @param  Closure(): T  $transfer  Makes one attempt.
     * @return T
     *
     * @throws StoragePutException|StorageGetException When the failure is not retryable, or the last attempt failed.
     */
    private function retryingStorage(Closure $transfer): mixed
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $transfer();
            } catch (StoragePutException|StorageGetException $exception) {
                if ($attempt >= self::MAX_ATTEMPTS || ! $exception->isRetryable()) {
                    throw $exception;
                }

                $this->pause($this->backoffMs($attempt));
            }
        }
    }

    private function backoffMs(int $attempt): int
    {
        return (int) (self::RETRY_BASE_MS * 2 ** ($attempt - 1));
    }
}
