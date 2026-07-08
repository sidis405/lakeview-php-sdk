<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Tests\Support;

use Lakeview\Sdk\Retry\Sleeper;

/**
 * A {@see Sleeper} that records every requested delay instead of pausing. Inject
 * it to assert the connector, poller, or transfer honored a delay as the minimum
 * wait without spending real wall-clock time in a test.
 */
final class RecordingSleeper implements Sleeper
{
    /**
     * The durations, in milliseconds, the caller asked to wait, in order.
     *
     * @var list<int>
     */
    public array $sleeps = [];

    public function sleep(int $milliseconds): void
    {
        $this->sleeps[] = $milliseconds;
    }
}
