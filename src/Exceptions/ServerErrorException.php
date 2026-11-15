<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

final class ServerErrorException extends LakeviewRequestException
{
    public const ?string CATEGORY = 'server';
}
