<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use Lakeview\Sdk\Data\OperationData;
use RuntimeException;

/**
 * Raised when a polled Operation reports a status that is neither a known terminal
 * (`succeeded`, `failed`, `cancelled`) nor a known transient (`queued`,
 * `running`). A degraded or empty 200 body coerces to an empty status, which is
 * not terminal, so without this guard `wait()` would sleep toward its poll budget
 * against a server that will never resolve. Failing fast surfaces the malformed
 * response immediately instead of draining the budget.
 *
 * It carries the Operation identity and the unexpected status the server reported.
 */
class UnexpectedOperationStatusException extends RuntimeException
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

    /**
     * Build the exception from the snapshot whose status could not be classified.
     */
    public static function fromOperation(OperationData $operation): self
    {
        return new self(
            operationId: $operation->id,
            status: $operation->status,
        );
    }
}
