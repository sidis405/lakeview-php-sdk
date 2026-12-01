<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Concerns\SendsPayload;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/** @implements ProducesDto<VideoData> */
final class UpdateVideoRequest extends Request implements HasBody, ProducesDto
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HydratesData;
    use SendsPayload;

    #[Override]
    protected Method $method = Method::PUT;

    /** @param  array{title: string, tags: list<string>, description?: ?string, orientation?: ?string, field_schema_id?: int|string, custom_fields?: array<string, mixed>}  $payload */
    public function __construct(
        private readonly string $videoId,
        private readonly array $payload,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}";
    }

    public function createDtoFromResponse(Response $response): VideoData
    {
        return $this->oneFrom($response, VideoData::fromJsonApi(...));
    }
}
