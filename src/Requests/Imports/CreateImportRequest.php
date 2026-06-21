<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Imports;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\ImportData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Create a Video by importing from a caller-owned URL: `POST /api/v1/imports`.
 *
 * Maps to operationId `v1.imports.store`. The JSON body carries the http or
 * https `url` the engine streams. The server replies `202 Accepted` with the
 * import operation, projected into a flat {@see ImportData}.
 */
class CreateImportRequest extends Request implements HasBody
{
    use HasIdempotencyKey;
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(private readonly string $url) {}

    public function resolveEndpoint(): string
    {
        return '/imports';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return ['url' => $this->url];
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
