<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\AudioTrackData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Finalize a standalone-audio Upload Session:
 * `POST /api/v1/videos/{video}/audio-track-uploads/{uploadSession}/finalize`.
 *
 * Maps to operationId `v1.videos.audio-track-uploads.finalize`.
 */
class FinalizeAudioTrackUploadRequest extends Request implements HasBody
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  array{declared_duration_seconds: int, parts: list<array{part_number: int, etag: string}>}  $payload  The finalize body.
     */
    public function __construct(
        private readonly string $videoId,
        private readonly string $uploadSessionId,
        private readonly array $payload,
    ) {}

    public function resolveEndpoint(): string
    {
        $videoId = $this->encodePathParameter($this->videoId);
        $uploadSessionId = $this->encodePathParameter($this->uploadSessionId);

        return "/videos/{$videoId}/audio-track-uploads/{$uploadSessionId}/finalize";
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
