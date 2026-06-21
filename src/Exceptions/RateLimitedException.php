<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * Too many requests (`rate_limited`).
 */
final class RateLimitedException extends RateLimitException {}
