<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

use RuntimeException;

final class UnexpectedOperationStatusException extends RuntimeException
{
    public function __construct(
        public readonly string $operationId,
        public readonly string $status,
    ) {
        parent::__construct("Operation {$operationId} reported the unknown status '{$status}'.");
    }
}
