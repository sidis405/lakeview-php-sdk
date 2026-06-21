<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Export;

/**
 * Progress snapshot delivered to the caller's progress callback after each
 * successfully downloaded object.
 *
 * `$bytesDownloaded` is the cumulative total across all objects completed in
 * the current run, not including objects skipped via `$alreadyDoneKeys`.
 */
class ExportDownloadProgress
{
    public function __construct(
        public readonly int $objectsCompleted,
        public readonly int $totalObjects,
        public readonly int $bytesDownloaded,
    ) {}
}
