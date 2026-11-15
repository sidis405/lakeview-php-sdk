<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\LiveStreams;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\LiveStreamData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Reads never disclose the ingest credential, so `ingestStreamKey` is null here.
 */
final class GetLiveStreamRequest extends Request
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
