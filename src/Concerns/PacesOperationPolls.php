<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Lakeview\Sdk\Data\OperationData;

trait PacesOperationPolls
{
    /** Clamps the server's poll_after_seconds so a hostile server cannot force an unbounded sleep. */
    private const int MAX_POLL_AFTER_SECONDS = 300;

    /** Used when the hint is missing or non-positive, so polling is never back-to-back. */
    private const int DEFAULT_POLL_AFTER_SECONDS = 2;

    /** Bounds a wait so a stuck server cannot loop it forever. Callers can raise it per call. */
    private const int DEFAULT_MAX_POLLS = 600;

    private function pollWaitFor(OperationData $operation): int
    {
        $hint = $operation->pollAfterSeconds;

        $wait = ($hint !== null && $hint > 0) ? $hint : self::DEFAULT_POLL_AFTER_SECONDS;

        return min($wait, self::MAX_POLL_AFTER_SECONDS);
    }
}
