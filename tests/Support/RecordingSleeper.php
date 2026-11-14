<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Tests\Support;

use Lakeview\Sdk\Retry\Sleeper;

final class RecordingSleeper implements Sleeper
{
    /** @var list<int> */
    public array $sleeps = [];

    public function sleep(int $milliseconds): void
    {
        $this->sleeps[] = $milliseconds;
    }
}
