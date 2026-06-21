<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Imports;

use Lakeview\Sdk\Data\ImportData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Fetch a single Import by its ID: `GET /api/v1/imports/{import}`.
 *
 * Maps to operationId `v1.imports.show`. The import operation envelope (`data`
 * plus top-level `meta`) is projected into a flat {@see ImportData}. This is the
 * request a caller polls while an import drives toward a terminal status.
 */
class GetImportRequest extends Request
{
    protected Method $method = Method::GET;

    public function __construct(private readonly string $importId) {}

    public function resolveEndpoint(): string
    {
        return "/imports/{$this->importId}";
    }

    /**
     * Project the import operation envelope (`data` + top-level `meta`) into a
     * flat {@see ImportData}.
     */
    public function createDtoFromResponse(Response $response): ImportData
    {
        return ImportData::fromJsonApi(
            data: (array) $response->json('data'),
            documentMeta: (array) $response->json('meta', []),
        );
    }
}
