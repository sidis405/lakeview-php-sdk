<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Assets;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\AssetData;
use Lakeview\Sdk\Data\PaginatedCollection;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * List the Assets attached to a Video: `GET /api/v1/videos/{video}/assets`.
 *
 * Maps to operationId `v1.videos.assets.index`. The endpoint returns the full
 * asset collection without server-side pagination; the response is projected
 * into a single-page {@see PaginatedCollection} of flat {@see AssetData} DTOs.
 */
class ListVideoAssetsRequest extends Request
{
    use EncodesPathParameters;

    protected Method $method = Method::GET;

    public function __construct(private readonly string $videoId) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}/assets";
    }

    /**
     * @return PaginatedCollection<AssetData>
     */
    public function createDtoFromResponse(Response $response): PaginatedCollection
    {
        return PaginatedCollection::fromJsonApi(
            payload: (array) $response->json(),
            itemFactory: static fn (array $item): AssetData => AssetData::fromJsonApi($item),
        );
    }
}
