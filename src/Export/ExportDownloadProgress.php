<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Export;

/** `$bytesDownloaded` is cumulative for the current run only. */
final readonly class ExportDownloadProgress
{
    public function __construct(
        public int $objectsCompleted,
        public int $totalObjects,
        public int $bytesDownloaded,
    ) {}
}
