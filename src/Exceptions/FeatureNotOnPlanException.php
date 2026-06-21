<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The feature is not available on the current plan (`feature_not_on_plan`).
 */
final class FeatureNotOnPlanException extends QuotaException {}
