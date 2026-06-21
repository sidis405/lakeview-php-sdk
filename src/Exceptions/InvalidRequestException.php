<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The category base for a malformed or non-applicable request (`meta.category` = `invalid_request`).
 */
class InvalidRequestException extends LakeviewRequestException {}
