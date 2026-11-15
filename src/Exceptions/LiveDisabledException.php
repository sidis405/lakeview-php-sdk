<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The server answers 503 because live streaming is switched off for everyone. It stays
 * off until an operator turns it back on, so retrying on a timer won't help.
 */
final class LiveDisabledException extends ProviderException {}
