<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\LiveStreams;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\LivePlaybackData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/** @implements ProducesDto<LivePlaybackData> */
final class GetLivePlaybackRequest extends Request implements ProducesDto
{
    use EncodesPathParameters;
    use HydratesData;

    #[Override]
    protected Method $method = Method::GET;

    public function __construct(
        private readonly string $liveStreamId,
        private readonly ?string $sessionRef = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/live-streams/{$this->encodePathParameter($this->liveStreamId)}/playback";
    }

    public function createDtoFromResponse(Response $response): LivePlaybackData
    {
        return $this->oneFrom($response, LivePlaybackData::fromJsonApi(...));
    }

    /** @return array<string, string> */
    protected function defaultQuery(): array
    {
        return $this->sessionRef === null ? [] : ['session_ref' => $this->sessionRef];
    }
}
