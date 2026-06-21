<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * A required provider is temporarily unavailable (`provider_budget_exhausted`).
 */
final class ProviderBudgetExhaustedException extends ProviderException {}
