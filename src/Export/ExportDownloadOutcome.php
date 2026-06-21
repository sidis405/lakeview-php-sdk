<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Export;

/**
 * The result of downloading a manifest's objects to a local directory.
 *
 * `$downloadedKeys` lists every storage key that was successfully written
 * under the destination directory in this run. `$paused` is true when the
 * caller's progress callback halted the run before every object was downloaded,
 * in which case `$downloadedKeys` covers only the objects written so far.
 */
class ExportDownloadOutcome
{
    /**
     * @param  list<string>  $downloadedKeys  Storage keys downloaded in this run.
     */
    public function __construct(
        public readonly array $downloadedKeys,
        public readonly bool $paused,
    ) {}
}
