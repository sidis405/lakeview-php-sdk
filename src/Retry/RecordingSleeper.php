<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Retry;

/**
 * A {@see Sleeper} that records every requested delay instead of pausing. Inject
 * it to assert the connector honored a server's `retry_after_seconds` as the
 * minimum wait without spending real wall-clock time in a test.
 */
final class RecordingSleeper implements Sleeper
{
    /**
     * The durations, in seconds, the connector asked to wait, in order.
     *
     * @var list<int>
     */
    public array $sleeps = [];

    public function sleep(int $seconds): void
    {
        $this->sleeps[] = $seconds;
    }
}
