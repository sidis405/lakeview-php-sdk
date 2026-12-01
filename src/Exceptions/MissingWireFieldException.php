<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use RuntimeException;

/**
 * A DTO read from an array found no value for a field the API always sends. A DTO
 * built by hand (`fromJsonApi()` or `fromArray()` on a webhook payload, say) throws
 * this; the SDK's own methods turn it into MissingFieldException, which also carries
 * the response.
 */
final class MissingWireFieldException extends RuntimeException
{
    public function __construct(public readonly string $field)
    {
        parent::__construct("No value for `{$field}`.");
    }
}
