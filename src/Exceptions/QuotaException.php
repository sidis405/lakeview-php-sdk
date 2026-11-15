<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

abstract class QuotaException extends LakeviewRequestException
{
    public const ?string CATEGORY = 'quota';
}
