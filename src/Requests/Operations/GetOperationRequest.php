<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Operations;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\OperationData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Fetch a single Operation by its ID: `GET /api/v1/operations/{operation}`.
 *
 * The JSON:API envelope is projected into a flat {@see OperationData} DTO, so
 * envelope knowledge stays behind `createDtoFromResponse`. This is the request
 * the Operation handle sends on every poll while waiting for a terminal status.
 */
class GetOperationRequest extends Request
{
    use EncodesPathParameters;

    protected Method $method = Method::GET;

    public function __construct(private readonly string $operationId) {}

    public function resolveEndpoint(): string
    {
        return "/operations/{$this->encodePathParameter($this->operationId)}";
    }

    /**
     * The top-level document `meta` is passed alongside `data` so the DTO can
     * fall back to `meta.poll_after_seconds` when the per-attribute hint is null.
     */
    public function createDtoFromResponse(Response $response): OperationData
    {
        return OperationData::fromJsonApi(
            data: (array) $response->json('data'),
            documentMeta: (array) $response->json('meta', []),
        );
    }
}
