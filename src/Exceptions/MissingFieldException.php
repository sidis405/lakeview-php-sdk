<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use RuntimeException;

/**
 * A response left out, or sent as null, a field the API always sends. Reading it as
 * `''`, `0` or `false` instead would hand the caller a value the server never stated.
 */
final class MissingFieldException extends RuntimeException
{
    public function __construct(public readonly string $field)
    {
        parent::__construct("The response has no value for `{$field}`, which the API always sends.");
    }
}
