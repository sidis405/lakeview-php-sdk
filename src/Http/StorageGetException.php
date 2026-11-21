<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

use RuntimeException;

final class StorageGetException extends RuntimeException
{
    use HasStorageStatus;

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
