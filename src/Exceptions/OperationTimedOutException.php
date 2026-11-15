<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use RuntimeException;

/**
 * Does not extend OperationFailedException, so a caller can tell a stuck server
 * apart from a real processing failure.
 */
final class OperationTimedOutException extends RuntimeException
{
    public function __construct(
        public readonly string $operationId,
        public readonly string $lastStatus,
        public readonly int $maxPolls,
    ) {
        $observed = $lastStatus === '' ? 'no status observed' : "last status '{$lastStatus}'";

        parent::__construct(
            "Operation {$operationId} did not reach a terminal status within {$maxPolls} polls ({$observed})."
        );
    }
}
