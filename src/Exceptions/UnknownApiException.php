<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * A typed fallback for an error whose `code` is missing or not in the known taxonomy, so the SDK never throws an untyped error off a malformed body.
 */
final class UnknownApiException extends LakeviewRequestException {}
