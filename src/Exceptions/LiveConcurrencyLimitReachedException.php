<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The simultaneous live stream limit has been reached (`live_concurrency_limit_reached`).
 */
final class LiveConcurrencyLimitReachedException extends QuotaException {}
