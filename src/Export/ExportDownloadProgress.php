<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Export;

/** `$bytesDownloaded` is cumulative for the current run only. */
class ExportDownloadProgress
{
    public function __construct(
        public readonly int $objectsCompleted,
        public readonly int $totalObjects,
        public readonly int $bytesDownloaded,
    ) {}
}
