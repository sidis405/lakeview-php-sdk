<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Export;

use RuntimeException;

/** The Export succeeded but the server sent no manifest, so there is nothing to download. */
final class ExportManifestMissingException extends RuntimeException
{
    public function __construct(public readonly string $exportId)
    {
        parent::__construct("Export {$exportId} succeeded without a manifest.");
    }
}
