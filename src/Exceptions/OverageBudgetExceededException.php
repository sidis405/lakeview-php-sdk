<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The server answers 402 because the work would take the Team past the Overage budget
 * it set. Retrying won't help until the Team raises or clears that budget.
 */
final class OverageBudgetExceededException extends QuotaException {}
