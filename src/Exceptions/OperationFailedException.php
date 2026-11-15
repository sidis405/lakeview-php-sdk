<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use Lakeview\Sdk\Data\OperationData;
use RuntimeException;

/**
 * Not a LakeviewRequestException: a failed or cancelled Operation arrives as a
 * successful HTTP response, not a 4xx/5xx error envelope.
 */
final class OperationFailedException extends RuntimeException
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
