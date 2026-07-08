<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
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
 * The server omits `data.relationships` and `included` unless the caller
 * appends `?include=` (e.g. `?include=renditions,assets`). When absent,
 * `$video->renditionIds`, `$video->assetIds`, `$video->latestProcessingJobId`,
 * and `$video->renditions` are empty/null. Use {@see VideosResource::get()}
 * with the `$include` parameter rather than setting query params directly.
 */
class GetVideoRequest extends Request
{
    use EncodesPathParameters;

    protected Method $method = Method::GET;

    public function __construct(private readonly string $videoId) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}";
    }

    public function createDtoFromResponse(Response $response): VideoData
    {
        return VideoData::fromJsonApi(
            data: (array) $response->json('data'),
            included: (array) $response->json('included', []),
        );
    }
}
