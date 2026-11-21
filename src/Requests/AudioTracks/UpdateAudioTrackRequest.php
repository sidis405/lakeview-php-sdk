<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\AudioTracks;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\AudioTrackData;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

final class UpdateAudioTrackRequest extends Request implements HasBody
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HasJsonBody;
    use HydratesData;

    #[Override]
    protected Method $method = Method::PATCH;

    /** @param  array{label?: ?string, language?: ?string}  $payload */
    public function __construct(
        private readonly string $audioTrackId,
        private readonly array $payload = [],
    ) {}

    public function resolveEndpoint(): string
    {
        return "/audio-tracks/{$this->encodePathParameter($this->audioTrackId)}";
    }

    public function createDtoFromResponse(Response $response): AudioTrackData
    {
        return $this->oneFrom($response, AudioTrackData::fromJsonApi(...));
    }

    /** @return array<string, mixed> */
    protected function defaultBody(): array
    {
        return $this->payload;
    }
}
