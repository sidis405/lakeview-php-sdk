<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

trait BacksOffExponentially
{
    private const int RETRY_BASE_MS = 100;

    private function backoffMs(int $attempt): int
    {
        return self::RETRY_BASE_MS << ($attempt - 1);
    }
}
