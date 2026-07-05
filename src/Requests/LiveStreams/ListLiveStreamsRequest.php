<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\LiveStreams;

use Lakeview\Sdk\Data\LiveStreamData;
use Lakeview\Sdk\Data\PaginatedCollection;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * List the caller's Live Streams: `GET /api/v1/live-streams`.
 *
 * Maps to operationId `v1.live-streams.index`. The response is projected into a
 * {@see PaginatedCollection} of flat {@see LiveStreamData} DTOs. The endpoint
 * returns the collection without server-side pagination, so nextUrl/prevUrl
 * resolve to null.
 */
class ListLiveStreamsRequest extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/live-streams';
    }

    /**
     * @return PaginatedCollection<LiveStreamData>
     */
    public function createDtoFromResponse(Response $response): PaginatedCollection
    {
        return PaginatedCollection::fromJsonApi(
            payload: (array) $response->json(),
            itemFactory: static fn (array $item): LiveStreamData => LiveStreamData::fromJsonApi($item),
        );
    }
}
