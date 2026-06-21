<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use RuntimeException;

/**
 * Raised when `wait()` gives up polling an Operation that never reached a terminal
 * status within its poll budget. This is the "I stopped waiting" outcome, distinct
 * from {@see OperationFailedException}, which is the "the Operation genuinely
 * failed or was cancelled" outcome. Neither extends the other so a caller can tell
 * a stuck server apart from a real processing failure.
 *
 * It carries the Operation identity, the last status observed before giving up,
 * and the poll budget that was exhausted.
 */
class OperationTimedOutException extends RuntimeException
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
