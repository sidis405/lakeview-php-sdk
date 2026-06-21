<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The category base for a throttled request (`meta.category` = `rate_limit`).
 */
abstract class RateLimitException extends LakeviewRequestException {}
