<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Operations;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\OperationData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Request cancellation of an in-flight Operation:
 * `POST /api/v1/operations/{operation}/cancel`.
 *
 * Maps to operationId `v1.operations.cancel`. The request carries no body. The
 * server returns the Operation in its post-cancel state, projected into a flat
 * {@see OperationData}.
 */
class CancelOperationRequest extends Request
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    protected Method $method = Method::POST;

    public function __construct(private readonly string $operationId) {}

    public function resolveEndpoint(): string
    {
        return "/operations/{$this->encodePathParameter($this->operationId)}/cancel";
    }

    public function createDtoFromResponse(Response $response): OperationData
    {
        return OperationData::fromJsonApi(
            data: (array) $response->json('data'),
            documentMeta: (array) $response->json('meta', []),
        );
    }
}
