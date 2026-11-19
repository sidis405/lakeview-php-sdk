<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

final class ServiceUnavailableException extends LakeviewRequestException
{
    public const ?string CATEGORY = 'server';
}
