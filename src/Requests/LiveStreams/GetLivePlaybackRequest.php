<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\LiveStreams;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\LivePlaybackData;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

final class GetLivePlaybackRequest extends Request
{
    use EncodesPathParameters;

    #[Override]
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
