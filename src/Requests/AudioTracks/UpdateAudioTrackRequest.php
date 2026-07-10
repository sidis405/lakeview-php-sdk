<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\AudioTracks;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\AudioTrackData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Relabel an audio track: `PATCH /api/v1/audio-tracks/{audioTrack}`.
 *
 * Maps to operationId `v1.audio-tracks.update`.
 */
class UpdateAudioTrackRequest extends Request implements HasBody
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HasJsonBody;

    protected Method $method = Method::PATCH;

    /**
     * @param  array{label?: ?string, language?: ?string}  $payload  The relabel body.
     */
    public function __construct(
        private readonly string $audioTrackId,
        private readonly array $payload = [],
    ) {}

    public function resolveEndpoint(): string
    {
        return "/audio-tracks/{$this->encodePathParameter($this->audioTrackId)}";
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->payload;
    }

    public function createDtoFromResponse(Response $response): AudioTrackData
    {
        return AudioTrackData::fromJsonApi((array) $response->json('data'));
    }
}
