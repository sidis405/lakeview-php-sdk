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

final class ChangeRestreamDestinationRequest extends Request implements HasBody
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HasJsonBody;
    use HydratesData;

    #[Override]
    protected Method $method = Method::PATCH;

    /** @param  array{label?: string, url?: string, stream_key?: string}  $payload */
    public function __construct(
        private readonly string $liveStreamId,
        private readonly string $destinationId,
        #[SensitiveParameter] private readonly array $payload,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/live-streams/{$this->encodePathParameter($this->liveStreamId)}/restream-destinations/{$this->encodePathParameter($this->destinationId)}";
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
