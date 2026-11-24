<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Operations;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/** @implements ProducesDto<OperationData> */
final class GetOperationRequest extends Request implements ProducesDto
{
    use EncodesPathParameters;
    use HydratesData;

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
        return $this->oneFrom($response, fn (array $data, array $included, array $meta): OperationData => OperationData::fromJsonApi($data, documentMeta: $meta));
    }
}
