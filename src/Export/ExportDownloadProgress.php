<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Export;

/** `$bytesDownloaded` counts the bytes this run has downloaded so far, not those of earlier runs. */
final readonly class ExportDownloadProgress
{
    public function __construct(
        public int $objectsCompleted,
        public int $totalObjects,
        public int $bytesDownloaded,
    ) {}
}
