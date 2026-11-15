<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

trait EncodesPathParameters
{
    /**
     * An id may come from untrusted input. Left unencoded, a '/', '..', '?' or '#' in it
     * would send the request to another path or query, still carrying the caller's token.
     */
    protected function encodePathParameter(int|string $value): string
    {
        return rawurlencode((string) $value);
    }
}
