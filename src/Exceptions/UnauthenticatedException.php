<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

final class UnauthenticatedException extends LakeviewRequestException
{
    public const ?string CATEGORY = 'authentication';
}
