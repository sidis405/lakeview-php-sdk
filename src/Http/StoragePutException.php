<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

use RuntimeException;

/**
 * A 403 is never retried: it usually means the presigned URL expired, and the same URL
 * will keep failing.
 */
final class StoragePutException extends RuntimeException
{
    use HasStorageStatus;
}
