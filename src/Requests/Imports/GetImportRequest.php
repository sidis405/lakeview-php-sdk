<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Imports;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\ImportData;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

final class GetImportRequest extends Request
{
    use EncodesPathParameters;

    #[Override]
    protected Method $method = Method::GET;

    public function __construct(private readonly string $importId) {}

    public function resolveEndpoint(): string
    {
        return "/imports/{$this->encodePathParameter($this->importId)}";
    }

    public function createDtoFromResponse(Response $response): ImportData
    {
        return ImportData::fromJsonApi(
            data: (array) $response->json('data'),
            documentMeta: (array) $response->json('meta', []),
        );
    }
}
