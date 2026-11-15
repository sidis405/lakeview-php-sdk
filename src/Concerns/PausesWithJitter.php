<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Illuminate\Support\Sleep;

trait PausesWithJitter
{
    /**
     * Up to a second of jitter stops clients that got the same server delay from retrying
     * in lockstep. It is a separate sleep so a test under Sleep::fake() still sees the exact delay.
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
