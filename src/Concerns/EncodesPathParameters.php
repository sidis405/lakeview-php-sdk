<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

trait EncodesPathParameters
{
    /**
     * Percent-encode a value for safe interpolation into a URL path segment.
     *
     * A consumer may pass an id sourced from their own untrusted input; without
     * encoding, a value containing '/', '..', '?', or '#' would rewrite the
     * request path or query under the caller's bearer token. rawurlencode leaves
     * ordinary ids (alphanumerics, '-', '_', '.', '~') untouched.
     */
    protected function encodePathParameter(int|string $value): string
    {
        return rawurlencode((string) $value);
    }
}
