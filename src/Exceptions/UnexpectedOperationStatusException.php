<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use Lakeview\Sdk\Data\OperationData;
use RuntimeException;

/**
 * A broken or empty 200 body leaves the Operation with an empty status, which is
 * neither queued, running nor finished. `wait()` throws this at once instead of
 * polling until it runs out of attempts.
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
