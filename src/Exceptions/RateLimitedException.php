<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

final class RateLimitedException extends LakeviewRequestException
{
    public const ?string CATEGORY = 'rate_limit';
}
