<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Only a strict `false` from the `$onProgress` callback pauses the upload.
 */
final readonly class UploadProgress
{
    use SerializesToArray;

    public function __construct(
        public int $bytesUploaded,
        public int $totalBytes,
        public int $partsCompleted,
        public int $totalParts,
    ) {}
}
