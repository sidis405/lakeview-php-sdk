<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Retry;

/**
 * The single sleep seam the SDK pauses through: connector retry backoff, Operation
 * and export poll pacing, and the upload/download transient-retry backoff all wait
 * through this one unit. Production sleeps for real; a test substitutes a recorder
 * so the wait is asserted, never slept.
 *
 * The unit is whole milliseconds so the finer-grained sub-second backoffs the
 * uploader and downloader compute share the seam with the second-granularity
 * server delays the connector and pollers honor.
 */
interface Sleeper
{
    /**
     * Pause for at least the given number of whole milliseconds. Implementations
     * must treat a non-positive duration as a no-op so callers can invoke it
     * unconditionally.
     */
    public function sleep(int $milliseconds): void;
}
