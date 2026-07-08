<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Retry;

/**
 * The production {@see Sleeper}: a real wall-clock pause in whole milliseconds. A
 * non-positive duration is a no-op so callers can invoke it unconditionally. A
 * small sub-second random jitter is added to the actual pause so many clients
 * retrying off the same server-requested delay do not realign into a thundering
 * herd. The jitter lives here, not at the call site, so the delay a test records
 * stays exact.
 *
 * The whole-second part is slept through `sleep()` and only the sub-second
 * remainder through `usleep()`, so a multi-minute clamped wait never hands
 * `usleep()` a value it may not honor.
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

        // Roll any full second the remainder plus jitter accrued back into sleep()
        // so usleep() is only ever handed a sub-second value.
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
