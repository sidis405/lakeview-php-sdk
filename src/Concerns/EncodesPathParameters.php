<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use InvalidArgumentException;

trait EncodesPathParameters
{
    /**
     * An id may come from untrusted input. Left unencoded, a '/', '?' or '#' in it
     * would send the request to another path or query, still carrying the caller's token.
     * Encoding leaves an empty id, '.' and '..' as they are, and a server or proxy reads
     * those as another path, so they are refused before anything is sent.
     *
     * @throws InvalidArgumentException
     */
    protected function encodePathParameter(int|string $value): string
    {
        $id = (string) $value;

        if (in_array($id, ['', '.', '..'], true)) {
            throw new InvalidArgumentException("'{$id}' cannot be an id: an id is never empty, '.' or '..'.");
        }

        return rawurlencode($id);
    }
}
