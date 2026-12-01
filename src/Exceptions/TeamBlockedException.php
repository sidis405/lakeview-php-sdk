<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * Lakeview staff blocked the Team the API Token acts for. Every call is refused until staff
 * unblock it, so a new token or a retry does not help.
 */
final class TeamBlockedException extends AuthorizationException {}
