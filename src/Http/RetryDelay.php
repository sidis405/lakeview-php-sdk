<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

/** @internal */
final class RetryDelay
{
    /** Bounds server hints so a caller cannot busy-loop or sleep indefinitely. */
    public static function seconds(int|float $seconds): int
    {
        return (int) max(1, min(300, ceil($seconds)));
    }
}
