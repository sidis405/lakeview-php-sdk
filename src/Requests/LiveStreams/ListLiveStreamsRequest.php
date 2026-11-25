<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\LiveStreams;

use Lakeview\Sdk\Concerns\HydratesDataList;
use Lakeview\Sdk\Data\LiveStreamData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * One page of live streams, newest first. The caller adds `page` and asks
 * again for each page up to `meta.last_page`.
 *
 * @implements ProducesDto<list<LiveStreamData>>
 */
final class ListLiveStreamsRequest extends Request implements ProducesDto
{
    use HydratesDataList;

    #[Override]
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/live-streams';
    }

    /** @return list<LiveStreamData> */
    public function createDtoFromResponse(Response $response): array
    {
        return $this->listFrom($response, LiveStreamData::fromJsonApi(...));
    }
}
