<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Assets;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\AssetData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Fetch a single Asset by its ID: `GET /api/v1/assets/{asset}`.
 *
 * Maps to operationId `v1.assets.show`. The JSON:API single-resource envelope
 * is projected into a flat {@see AssetData}.
 */
class GetAssetRequest extends Request
{
    use EncodesPathParameters;

    protected Method $method = Method::GET;

    public function __construct(private readonly string $assetId) {}

    public function resolveEndpoint(): string
    {
        return "/assets/{$this->encodePathParameter($this->assetId)}";
    }

    public function createDtoFromResponse(Response $response): AssetData
    {
        return AssetData::fromJsonApi((array) $response->json('data'));
    }
}
