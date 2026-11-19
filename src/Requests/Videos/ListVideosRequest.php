<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\HydratesDataList;
use Lakeview\Sdk\Data\VideoData;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * One page of videos, newest first. The caller adds the `page` and
 * `filter[folder_id]` query parameters, and asks again for each page up to
 * `meta.last_page`.
 */
final class ListVideosRequest extends Request
{
    use HydratesDataList;

    #[Override]
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/videos';
    }

    /** @return list<VideoData> */
    public function createDtoFromResponse(Response $response): array
    {
        return $this->listFrom($response, VideoData::fromJsonApi(...));
    }
}
