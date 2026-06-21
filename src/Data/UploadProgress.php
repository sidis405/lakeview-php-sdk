<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * A byte-level progress snapshot handed to the caller's `$onProgress` callback
 * after each part completes.
 *
 * The callback may return `false` (strict) to pause the upload after the current
 * part; any other return value lets it continue.
 */
class UploadProgress extends Data
{
    public function __construct(
        public readonly int $bytesUploaded,
        public readonly int $totalBytes,
        public readonly int $partsCompleted,
        public readonly int $totalParts,
    ) {}
}
