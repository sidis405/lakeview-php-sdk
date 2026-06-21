<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The idempotency key was already used with a different request (`idempotency_key_reused`).
 */
final class IdempotencyKeyReusedException extends InvalidRequestException {}
