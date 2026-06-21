<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The category base for a missing or invalid credential (`meta.category` = `authentication`).
 */
abstract class AuthenticationException extends LakeviewRequestException {}
