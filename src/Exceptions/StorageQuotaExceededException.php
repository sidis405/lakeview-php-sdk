<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The action would exceed the plan storage quota (`storage_quota_exceeded`).
 */
class StorageQuotaExceededException extends QuotaException {}
