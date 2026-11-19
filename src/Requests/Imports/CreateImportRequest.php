<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Imports;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\ImportData;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

final class CreateImportRequest extends Request implements HasBody
{
    use HasIdempotencyKey;
    use HasJsonBody;

    #[Override]
    protected Method $method = Method::POST;

    public function __construct(private readonly string $url) {}

    public function resolveEndpoint(): string
    {
        return '/imports';
    }

    public function createDtoFromResponse(Response $response): ImportData
    {
        return ImportData::fromJsonApi(
            data: (array) $response->json('data'),
            documentMeta: (array) $response->json('meta', []),
        );
    }

    /** @return array<string, mixed> */
    protected function defaultBody(): array
    {
        return ['url' => $this->url];
    }
}
