<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\LiveStreams;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\RestreamDestinationData;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use SensitiveParameter;

/**
 * A live stream has at most 5 destinations; a 6th gets a 422.
 */
final class AddRestreamDestinationRequest extends Request implements HasBody
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HasJsonBody;
    use HydratesData;

    #[Override]
    protected Method $method = Method::POST;

    /** @param  array{label: string, platform: string, url: string, stream_key: string}  $payload */
    public function __construct(
        private readonly string $liveStreamId,
        #[SensitiveParameter] private readonly array $payload,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/live-streams/{$this->encodePathParameter($this->liveStreamId)}/restream-destinations";
    }

    public function createDtoFromResponse(Response $response): RestreamDestinationData
    {
        return $this->oneFrom($response, RestreamDestinationData::fromJsonApi(...));
    }

    /** @return array<string, mixed> */
    protected function defaultBody(): array
    {
        return $this->payload;
    }
}
