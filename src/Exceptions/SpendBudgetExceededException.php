<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The server answers 402 because the action would take the User past the monthly spend
 * budget they set. Retrying won't help until the User raises or clears that budget.
 */
final class SpendBudgetExceededException extends QuotaException {}
