<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Export;

use Lakeview\Sdk\Data\ExportManifestData;
use Lakeview\Sdk\Data\OperationData;

/**
 * The manifest is null until the export succeeds. Re-polling a succeeded export re-signs
 * its URLs, which is how expired download URLs get refreshed.
 */
class ExportPollResult
{
    public function __construct(
        public readonly OperationData $operation,
        public readonly ?ExportManifestData $manifest,
    ) {}
}
