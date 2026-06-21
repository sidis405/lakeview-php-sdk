<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Data\RenditionData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * List the Renditions for a Video: `GET /api/v1/videos/{video}/renditions`.
 *
 * Maps to operationId `v1.videos.renditions.index`. The response is projected
 * into a {@see PaginatedCollection} of flat {@see RenditionData} DTOs.
 * Pagination links and meta are read from the top-level `links` and `meta`
 * objects in the envelope — never constructed by the caller.
 */
class ListVideoRenditionsRequest extends Request
{
    protected Method $method = Method::GET;

    public function __construct(private readonly string $videoId) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->videoId}/renditions";
    }

    /**
     * Project the JSON:API list envelope into a paginated collection of flat
     * {@see RenditionData} DTOs.
     *
     * @return PaginatedCollection<RenditionData>
     */
    public function createDtoFromResponse(Response $response): PaginatedCollection
    {
        return PaginatedCollection::fromJsonApi(
            payload: (array) $response->json(),
            itemFactory: static fn (array $item): RenditionData => RenditionData::fromJsonApi($item),
        );
    }
}
