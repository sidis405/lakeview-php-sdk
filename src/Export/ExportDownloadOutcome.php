<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Export;

final readonly class ExportDownloadOutcome
{
    /** @param  list<string>  $downloadedKeys  Only the keys this run downloaded, so after a pause it lists just part of the export. */
    public function __construct(
        public array $downloadedKeys,
        public bool $paused,
    ) {}
}
