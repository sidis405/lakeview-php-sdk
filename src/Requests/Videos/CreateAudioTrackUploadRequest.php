<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\UploadPlan;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

final class CreateAudioTrackUploadRequest extends Request implements HasBody
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HasJsonBody;

    #[Override]
    protected Method $method = Method::POST;

    /** @param  array{file_name: string, file_size: int, content_type: string, content_hash?: ?string}  $payload */
    public function __construct(
        private readonly string $videoId,
        private readonly array $payload,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}/audio-track-uploads";
    }

    public function createDtoFromResponse(Response $response): UploadPlan
    {
        return UploadPlan::fromResponse(
            data: (array) $response->json('data'),
            meta: (array) $response->json('meta', []),
        );
    }

    /** @return array<string, mixed> */
    protected function defaultBody(): array
    {
        return $this->payload;
    }
}
