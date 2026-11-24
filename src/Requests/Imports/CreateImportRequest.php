<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Imports;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\ImportData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/** @implements ProducesDto<ImportData> */
final class CreateImportRequest extends Request implements HasBody, ProducesDto
{
    use HasIdempotencyKey;
    use HasJsonBody;
    use HydratesData;

    #[Override]
    protected Method $method = Method::POST;

    public function __construct(private readonly string $url) {}

    public function resolveEndpoint(): string
    {
        return '/imports';
    }

    public function createDtoFromResponse(Response $response): ImportData
    {
        return $this->oneFrom($response, fn (array $data, array $included, array $meta): ImportData => ImportData::fromJsonApi($data, documentMeta: $meta));
    }

    /** @return array<string, mixed> */
    protected function defaultBody(): array
    {
        return ['url' => $this->url];
    }
}
