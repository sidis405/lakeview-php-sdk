<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Exports;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * The Idempotency-Key means a POST retried within 24 hours gets the first export back
 * instead of starting a second one. The export always holds the Source (when the Video
 * has one) and any Assets a person uploaded. `tiers` adds Renditions or generated Assets; empty `tiers` is left out
 * of the body, so neither is added.
 *
 * @implements ProducesDto<OperationData>
 */
final class CreateExportRequest extends Request implements HasBody, ProducesDto
{
    use HasIdempotencyKey;
    use HasJsonBody;
    use HydratesData;

    #[Override]
    protected Method $method = Method::POST;

    /** @param  list<string>  $tiers */
    public function __construct(private readonly array $tiers = []) {}

    public function resolveEndpoint(): string
    {
        return '/exports';
    }

    public function createDtoFromResponse(Response $response): OperationData
    {
        return $this->oneFrom($response, fn (array $data, array $included, array $meta): OperationData => OperationData::fromJsonApi($data, documentMeta: $meta));
    }

    /** @return array<string, mixed> */
    protected function defaultBody(): array
    {
        if ($this->tiers === []) {
            return [];
        }

        return ['tiers' => $this->tiers];
    }
}
