<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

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

final class FinalizeAudioTrackUploadRequest extends Request implements HasBody
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HasJsonBody;
    use HydratesData;

    #[Override]
    protected Method $method = Method::POST;

    /** @param  array{declared_duration_seconds: int, parts: list<array{part_number: int, etag: string}>}  $payload */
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
