<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Retry;

/**
 * The seam the connector pauses through before honoring a server-requested retry
 * delay. Saloon's own back-off interval is captured once at the top of its send
 * loop and cannot be changed per attempt, so when the API hands back a
 * `retry_after_seconds` (or a `Retry-After` header) the connector waits that long
 * through this seam before allowing the next attempt. Production sleeps for real;
 * a test substitutes a recorder so the wait is asserted, never slept.
 */
interface Sleeper
{
    /**
     * Pause for at least the given number of whole seconds.
     */
    public function sleep(int $seconds): void;
}
