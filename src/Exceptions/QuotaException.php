<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The category base for a plan quota, entitlement, or allowance denial (`meta.category` = `quota`).
 */
abstract class QuotaException extends LakeviewRequestException {}
