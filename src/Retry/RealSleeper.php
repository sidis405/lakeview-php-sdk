<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Retry;

/**
 * The production {@see Sleeper}: a real wall-clock pause. A non-positive duration
 * is a no-op so the connector can call it unconditionally.
 */
final class RealSleeper implements Sleeper
{
    public function sleep(int $seconds): void
    {
        if ($seconds > 0) {
            sleep($seconds);
        }
    }
}
