<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use Lakeview\Sdk\Enums\OperationStatus;
use RuntimeException;

/**
 * Does not extend OperationFailedException, so a caller can tell a stuck server
 * apart from a real processing failure.
 */
final class OperationTimedOutException extends RuntimeException
{
    public function __construct(
        public readonly string $operationId,
        public readonly OperationStatus $lastStatus,
        public readonly int $maxPolls,
    ) {
        parent::__construct(
            "Operation {$operationId} did not reach a terminal status within {$maxPolls} polls (last status '{$lastStatus->value}')."
        );
    }
}
