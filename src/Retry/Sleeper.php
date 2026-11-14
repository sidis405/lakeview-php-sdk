<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Retry;

/** Milliseconds, so the sub-second transfer backoffs share the seam with second-granularity server delays. */
interface Sleeper
{
    /** A non-positive duration must be a no-op, so callers can invoke it unconditionally. */
    public function sleep(int $milliseconds): void;
}
