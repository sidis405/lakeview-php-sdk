<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Assets;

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
 * into a single-page {@see PaginatedCollection} of flat {@see AssetData} DTOs
 * (nextUrl/prevUrl will be null). The PaginatedCollection wrapper is kept so a
 * later paginated revision reuses the same seam without a breaking change.
 */
class ListVideoAssetsRequest extends Request
{
    protected Method $method = Method::GET;

    public function __construct(private readonly string $videoId) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->videoId}/assets";
    }

    /**
     * Project the JSON:API list envelope into a paginated collection of flat
     * {@see AssetData} DTOs.
     *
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
