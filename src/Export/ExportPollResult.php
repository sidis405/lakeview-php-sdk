<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Export;

use Lakeview\Sdk\Data\ExportManifestData;
use Lakeview\Sdk\Data\OperationData;

/**
 * The projection of a `GET /exports/{id}` response.
 *
 * The export poll endpoint carries both the Operation lifecycle snapshot (`data`)
 * and the manifest (`meta.manifest`). The manifest is `null` while the export is
 * still running and populated on `succeeded`. Re-polling a succeeded export also
 * re-signs the manifest URLs, which is how the downloader refreshes expired URLs
 * by re-polling rather than fetching a separate endpoint.
 */
class ExportPollResult
{
    public function __construct(
        public readonly OperationData $operation,
        public readonly ?ExportManifestData $manifest,
    ) {}
}
