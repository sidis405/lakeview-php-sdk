<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The principal may not access this resource (`forbidden`).
 */
class ForbiddenException extends AuthorizationException {}
