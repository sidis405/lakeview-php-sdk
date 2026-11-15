<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\LiveStreams;

use Lakeview\Sdk\Data\LiveStreamData;
use Lakeview\Sdk\Data\PaginatedCollection;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * The server does not paginate this list, so it comes back as a single page.
 */
final class ListLiveStreamsRequest extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/live-streams';
    }

    /** @return PaginatedCollection<LiveStreamData> */
    public function createDtoFromResponse(Response $response): PaginatedCollection
    {
        return PaginatedCollection::fromJsonApi(
            payload: (array) $response->json(),
            itemFactory: static fn (array $item): LiveStreamData => LiveStreamData::fromJsonApi($item),
        );
    }
}
