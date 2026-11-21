<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\LiveStreams;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HydratesDataList;
use Lakeview\Sdk\Data\RestreamDestinationData;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

final class ListRestreamDestinationsRequest extends Request
{
    use EncodesPathParameters;
    use HydratesDataList;

    #[Override]
    protected Method $method = Method::GET;

    public function __construct(private readonly string $liveStreamId) {}

    public function resolveEndpoint(): string
    {
        return "/live-streams/{$this->encodePathParameter($this->liveStreamId)}/restream-destinations";
    }

    /** @return list<RestreamDestinationData> */
    public function createDtoFromResponse(Response $response): array
    {
        return $this->listFrom($response, RestreamDestinationData::fromJsonApi(...));
    }
}
