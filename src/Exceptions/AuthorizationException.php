<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The category base for a credential that may not perform the action (`meta.category` = `authorization`).
 */
abstract class AuthorizationException extends LakeviewRequestException {}
