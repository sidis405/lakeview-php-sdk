<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Only a strict `false` from the `$onProgress` callback pauses the upload.
 */
class UploadProgress
{
    use SerializesToArray;

    public function __construct(
        public readonly int $bytesUploaded,
        public readonly int $totalBytes,
        public readonly int $partsCompleted,
        public readonly int $totalParts,
    ) {}
}
