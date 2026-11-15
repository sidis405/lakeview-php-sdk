<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Illuminate\Support\Sleep;

trait PausesWithJitter
{
    /**
     * Adds up to one second of random delay, so clients told to wait the same time don't
     * all retry at the same moment. The random part is a separate sleep, so a test under
     * `Sleep::fake()` still sees the exact delay the server asked for.
     */
    private function pause(int $milliseconds): void
    {
        if ($milliseconds <= 0) {
            return;
        }

        Sleep::for($milliseconds)->milliseconds();
        Sleep::for(random_int(0, 1_000_000))->microseconds();
    }
}
