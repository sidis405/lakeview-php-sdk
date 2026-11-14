<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

trait EncodesPathParameters
{
    /**
     * An id may come from untrusted input. Unencoded, a '/', '..', '?' or '#' would
     * rewrite the request path or query under the caller's bearer token.
     */
    protected function encodePathParameter(int|string $value): string
    {
        return rawurlencode((string) $value);
    }
}
