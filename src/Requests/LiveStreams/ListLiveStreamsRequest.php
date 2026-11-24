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
 * The server does not paginate this list, so it comes back whole.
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
