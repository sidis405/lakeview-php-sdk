<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The category base for a throttled request (`meta.category` = `rate_limit`).
 */
class RateLimitException extends LakeviewRequestException {}
