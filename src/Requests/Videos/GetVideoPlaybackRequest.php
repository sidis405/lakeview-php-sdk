<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\PlaybackData;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

final class GetVideoPlaybackRequest extends Request
{
    use EncodesPathParameters;

    #[Override]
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
