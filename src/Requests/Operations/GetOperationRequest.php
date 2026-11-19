<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Operations;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\OperationData;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

final class GetOperationRequest extends Request
{
    use EncodesPathParameters;

    #[Override]
    protected Method $method = Method::GET;

    public function __construct(private readonly string $operationId) {}

    public function resolveEndpoint(): string
    {
        return "/operations/{$this->encodePathParameter($this->operationId)}";
    }

    /**
     * Passes the response's top-level `meta` too, so the DTO can use
     * `meta.poll_after_seconds` when the attribute is null.
     */
    public function createDtoFromResponse(Response $response): OperationData
    {
        return OperationData::fromJsonApi(
            data: (array) $response->json('data'),
            documentMeta: (array) $response->json('meta', []),
        );
    }
}
