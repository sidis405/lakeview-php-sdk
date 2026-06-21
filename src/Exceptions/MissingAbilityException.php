<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The token is missing a required ability (`missing_ability`).
 */
final class MissingAbilityException extends AuthorizationException {}
