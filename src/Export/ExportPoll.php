<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Export;

use Lakeview\Sdk\Data\ExportManifestData;
use Lakeview\Sdk\Data\OperationData;

/**
 * One answer from `/exports/{id}`: the Export's progress, and its manifest once it has succeeded.
 *
 * @internal
 */
final readonly class ExportPoll
{
    public function __construct(
        public OperationData $export,
        public ?ExportManifestData $manifest,
    ) {}
}
