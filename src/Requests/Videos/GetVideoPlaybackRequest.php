<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\PlaybackData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Fetch a Video's playback handle: `GET /api/v1/videos/{video}/playback`.
 *
 * Maps to operationId `v1.videos.playback.show`. The response is a `playback`
 * resource carrying the playlist URL, the side-channel URLs, the caption tracks,
 * and a short-lived signed token, projected into a flat {@see PlaybackData}.
 *
 * The optional `viewer_ref` query parameter scopes the issued token to a viewer
 * for analytics attribution; pass it via {@see VideosResource::playback()}
 * rather than setting the query directly.
 */
class GetVideoPlaybackRequest extends Request
{
    use EncodesPathParameters;

    protected Method $method = Method::GET;

    public function __construct(private readonly string $videoId) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}/playback";
    }

    public function createDtoFromResponse(Response $response): PlaybackData
    {
        return PlaybackData::fromJsonApi((array) $response->json('data'));
    }
}
