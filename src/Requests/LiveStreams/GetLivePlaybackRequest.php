<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\LiveStreams;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\LivePlaybackData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Resolve playback for a Live Stream: `GET /api/v1/live-streams/{liveStream}/playback`.
 *
 * Maps to operationId `v1.live-streams.playback.show`. The JSON:API envelope is
 * projected into a flat {@see LivePlaybackData}. An optional viewer
 * `session_ref` can be supplied via {@see LiveStreamsResource::playback()},
 * which the server echoes back on the resolved playback resource.
 */
class GetLivePlaybackRequest extends Request
{
    use EncodesPathParameters;

    protected Method $method = Method::GET;

    public function __construct(private readonly string $liveStreamId) {}

    public function resolveEndpoint(): string
    {
        return "/live-streams/{$this->encodePathParameter($this->liveStreamId)}/playback";
    }

    public function createDtoFromResponse(Response $response): LivePlaybackData
    {
        return LivePlaybackData::fromJsonApi((array) $response->json('data'));
    }
}
