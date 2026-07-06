<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\VideoData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Update a Video's metadata: `PUT /api/v1/videos/{video}`.
 *
 * Maps to operationId `v1.videos.update`. The JSON body is the metadata write
 * shape (`title` and `tags` required; `description`, `orientation` optional).
 * The updated Video is returned as a 200 `VideoResource`, projected into a flat
 * {@see VideoData}.
 *
 * This is a mutating request and carries an auto-generated Idempotency-Key.
 */
class UpdateVideoRequest extends Request implements HasBody
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HasJsonBody;

    protected Method $method = Method::PUT;

    /**
     * @param  array{title: string, tags: list<string>, description?: ?string, orientation?: ?string}  $payload  The metadata write body.
     */
    public function __construct(
        private readonly string $videoId,
        private readonly array $payload,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}";
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->payload;
    }

    public function createDtoFromResponse(Response $response): VideoData
    {
        return VideoData::fromJsonApi(
            data: (array) $response->json('data'),
            included: (array) $response->json('included', []),
        );
    }
}
