<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Retry;

/**
 * The production {@see Sleeper}: a real wall-clock pause. A non-positive duration
 * is a no-op so the connector can call it unconditionally. A small sub-second
 * random jitter is added to the actual pause so many clients retrying off the same
 * server-requested delay do not realign into a thundering herd. The jitter lives
 * here, not in the connector, so the delay a test records stays exact.
 */
final class RealSleeper implements Sleeper
{
    public function sleep(int $seconds): void
    {
        if ($seconds <= 0) {
            return;
        }

        usleep($seconds * 1_000_000 + random_int(0, 1_000_000));
    }
}
