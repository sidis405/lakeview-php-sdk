<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * A request with this idempotency key is still in flight (`idempotency_conflict_in_flight`).
 */
final class IdempotencyConflictInFlightException extends InvalidRequestException {}
