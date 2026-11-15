<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Export;

final readonly class ExportDownloadOutcome
{
    /** @param  list<string>  $downloadedKeys  Only this run's keys, so a paused run lists a subset. */
    public function __construct(
        public array $downloadedKeys,
        public bool $paused,
    ) {}
}
