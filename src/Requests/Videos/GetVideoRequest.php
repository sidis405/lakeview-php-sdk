<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Data\VideoData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Fetch a single Video by its ID: `GET /api/v1/videos/{video}`.
 *
 * Maps to operationId `v1.videos.show`. The JSON:API envelope is projected
 * into a flat {@see VideoData} DTO — consumers call `$response->dto()` and
 * receive typed, flat fields. All envelope knowledge is behind
 * `createDtoFromResponse`.
 *
 * Pass `?include=renditions` in the query to receive included renditions
 * hydrated as `$video->renditions`; omitting it leaves `$video->renditions`
 * empty while `$video->renditionIds` is always populated.
 */
class GetVideoRequest extends Request
{
    protected Method $method = Method::GET;

    public function __construct(private readonly string $videoId) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->videoId}";
    }

    /**
     * Project the JSON:API single-resource envelope into a flat {@see VideoData}.
     */
    public function createDtoFromResponse(Response $response): VideoData
    {
        return VideoData::fromJsonApi(
            data: (array) $response->json('data'),
            included: (array) $response->json('included', []),
        );
    }
}
