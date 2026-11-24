<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http;

/** @internal */
final class RetryDelay
{
    /** A shorter wait would turn a zero or negative hint into a busy loop. */
    private const int MIN_SECONDS = 1;

    /** A longer wait would let one server hint hold the caller for as long as it likes. */
    private const int MAX_SECONDS = 300;

    /** Rounds up, so a hint of half a second waits a full one and never less than asked. */
    public static function seconds(int|float $seconds): int
    {
        return (int) max(self::MIN_SECONDS, min(self::MAX_SECONDS, ceil($seconds)));
    }
}
