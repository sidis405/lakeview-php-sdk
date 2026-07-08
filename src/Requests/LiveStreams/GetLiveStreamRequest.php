<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\LiveStreams;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\LiveStreamData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Fetch a single Live Stream by its ID: `GET /api/v1/live-streams/{liveStream}`.
 *
 * Maps to operationId `v1.live-streams.show`. The JSON:API envelope is projected
 * into a flat {@see LiveStreamData} DTO. The ingest credential is never disclosed
 * on a read, so `$stream->ingestStreamKey` is null here.
 */
class GetLiveStreamRequest extends Request
{
    use EncodesPathParameters;

    protected Method $method = Method::GET;

    public function __construct(private readonly string $liveStreamId) {}

    public function resolveEndpoint(): string
    {
        return "/live-streams/{$this->encodePathParameter($this->liveStreamId)}";
    }

    public function createDtoFromResponse(Response $response): LiveStreamData
    {
        return LiveStreamData::fromJsonApi((array) $response->json('data'));
    }
}
