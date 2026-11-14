<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * Fallback for a missing or unknown `code`, so the SDK never throws an untyped error.
 */
final class UnknownApiException extends LakeviewRequestException {}
