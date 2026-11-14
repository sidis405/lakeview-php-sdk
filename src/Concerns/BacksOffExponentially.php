<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

/**
 * @property-read int $retryBaseMs
 * @property-read int $maxBackoffMs
 */
trait BacksOffExponentially
{
    private function backoffMs(int $attempt): int
    {
        return (int) min($this->retryBaseMs * (2 ** ($attempt - 1)), $this->maxBackoffMs);
    }
}
