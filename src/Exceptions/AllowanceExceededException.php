<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The server answers 402 because the work would take the Team past its Allowance for
 * this billing period. Retrying won't help until the Team upgrades its plan or the
 * next period starts.
 */
final class AllowanceExceededException extends QuotaException {}
