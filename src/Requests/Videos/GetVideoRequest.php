<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * The server omits `data.relationships` and `included` unless `?include=` is
 * sent, so `renditionIds`, `assetIds`, `latestProcessingJobId` and `renditions`
 * are empty without it. Pass `$include` to VideosResource::get().
 *
 * @implements ProducesDto<VideoData>
 */
final class GetVideoRequest extends Request implements ProducesDto
{
    use EncodesPathParameters;
    use HydratesData;

    #[Override]
    protected Method $method = Method::GET;

    /** @param  array<string>  $include */
    public function __construct(
        private readonly string $videoId,
        private readonly array $include = [],
    ) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}";
    }

    public function createDtoFromResponse(Response $response): VideoData
    {
        return $this->oneFrom($response, VideoData::fromJsonApi(...));
    }

    /** @return array<string, string> */
    protected function defaultQuery(): array
    {
        return $this->include === [] ? [] : ['include' => implode(',', $this->include)];
    }
}
