<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The live streaming allowance for this period is exhausted (`live_allowance_exhausted`).
 */
class LiveAllowanceExhaustedException extends QuotaException {}
