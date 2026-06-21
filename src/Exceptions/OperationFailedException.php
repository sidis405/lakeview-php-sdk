<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use Lakeview\Sdk\Data\OperationData;
use RuntimeException;

/**
 * Raised when a waited-on Operation reaches a terminal failure: `failed` or
 * `cancelled`. This is distinct from the {@see LakeviewRequestException}
 * hierarchy: a failed Operation arrives as a successful HTTP response whose body
 * reports the job did not complete, not as a 4xx/5xx error envelope. The handle's
 * `wait()` raises this so a caller can branch on a genuine processing failure
 * separately from a transport or authorization error.
 *
 * It carries the Operation identity and the server-supplied `error.class` and
 * `error.reason` so the caller reads the failure cause without re-polling.
 */
class OperationFailedException extends RuntimeException
{
    public function __construct(
        public readonly string $operationId,
        public readonly string $operationType,
        public readonly string $status,
        public readonly ?string $errorClass,
        public readonly ?string $errorReason,
    ) {
        $reason = $errorReason ?? 'no reason supplied';

        parent::__construct(
            "Operation {$operationId} ({$operationType}) ended as '{$status}': {$reason}"
        );
    }

    /**
     * Build the exception from the terminal Operation snapshot that failed.
     */
    public static function fromOperation(OperationData $operation): self
    {
        return new self(
            operationId: $operation->id,
            operationType: $operation->type,
            status: $operation->status,
            errorClass: $operation->errorClass,
            errorReason: $operation->errorReason,
        );
    }
}
