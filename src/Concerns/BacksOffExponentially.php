<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

trait BacksOffExponentially
{
    private const int MAX_ATTEMPTS = 3;

    private const int RETRY_BASE_MS = 100;

    private function backoffMs(int $attempt): int
    {
        return (int) (self::RETRY_BASE_MS * 2 ** ($attempt - 1));
    }
}
