<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

abstract class InvalidRequestException extends LakeviewRequestException
{
    public const ?string CATEGORY = 'invalid_request';
}
