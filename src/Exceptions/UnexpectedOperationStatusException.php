<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use Lakeview\Sdk\Data\OperationData;
use RuntimeException;

/**
 * A degraded or empty 200 body coerces to an empty status, which is not terminal.
 * Without this, `wait()` would poll until its budget ran out against a server
 * that will never resolve.
 */
final class UnexpectedOperationStatusException extends RuntimeException
{
    public function __construct(
        public readonly string $operationId,
        public readonly string $status,
    ) {
        $observed = $status === '' ? 'an empty status' : "the unknown status '{$status}'";

        parent::__construct(
            "Operation {$operationId} reported {$observed}; expected one of queued, running, succeeded, failed, cancelled."
        );
    }

    public static function fromOperation(OperationData $operation): self
    {
        return new self(
            operationId: $operation->id,
            status: $operation->status,
        );
    }
}
