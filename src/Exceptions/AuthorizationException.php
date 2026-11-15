<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

abstract class AuthorizationException extends LakeviewRequestException
{
    public const ?string CATEGORY = 'authorization';
}
