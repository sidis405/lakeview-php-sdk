<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The category base for an upstream provider being temporarily unavailable (`meta.category` = `provider`).
 */
abstract class ProviderException extends LakeviewRequestException {}
