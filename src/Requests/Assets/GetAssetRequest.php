<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Assets;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\AssetData;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

final class GetAssetRequest extends Request
{
    use EncodesPathParameters;
    use HydratesData;

    #[Override]
    protected Method $method = Method::GET;

    public function __construct(private readonly string $assetId) {}

    public function resolveEndpoint(): string
    {
        return "/assets/{$this->encodePathParameter($this->assetId)}";
    }

    public function createDtoFromResponse(Response $response): AssetData
    {
        return $this->oneFrom($response, AssetData::fromJsonApi(...));
    }
}
