<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Retry;

/**
 * Up to a second of jitter stops clients that got the same server delay from retrying
 * in lockstep. It lives here, not at the call site, so the delay a test records stays exact.
 * Whole seconds go through sleep() because usleep() may not honor values of a second or more.
 */
final class RealSleeper implements Sleeper
{
    public function sleep(int $milliseconds): void
    {
        if ($milliseconds <= 0) {
            return;
        }

        $wholeSeconds = intdiv($milliseconds, 1000);
        $remainderMicros = ($milliseconds % 1000) * 1000 + random_int(0, 1_000_000);

        $wholeSeconds += intdiv($remainderMicros, 1_000_000);
        $remainderMicros %= 1_000_000;

        if ($wholeSeconds > 0) {
            sleep($wholeSeconds);
        }

        if ($remainderMicros > 0) {
            usleep($remainderMicros);
        }
    }
}
