<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Export;

class ExportDownloadOutcome
{
    /** @param  list<string>  $downloadedKeys  Only this run's keys, so a paused run lists a subset. */
    public function __construct(
        public readonly array $downloadedKeys,
        public readonly bool $paused,
    ) {}
}
