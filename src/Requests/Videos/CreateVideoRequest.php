<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\VideoData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Create a Video from metadata alone: `POST /api/v1/videos`.
 *
 * Maps to operationId `v1.videos.store`. The JSON body carries the metadata
 * (`title` required; `description`, `tags`, `orientation` optional). The created
 * Video starts with no Source attached and is returned as a 201 `VideoResource`,
 * projected into a flat {@see VideoData}.
 *
 * This is a mutating request and carries an auto-generated Idempotency-Key so a
 * retried POST deduplicates against the original instead of creating a second
 * Video.
 */
class CreateVideoRequest extends Request implements HasBody
{
    use HasIdempotencyKey;
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  array{title: string, description?: ?string, tags?: list<string>, orientation?: ?string}  $payload  The create body.
     */
    public function __construct(private readonly array $payload) {}

    public function resolveEndpoint(): string
    {
        return '/videos';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->payload;
    }

    /**
     * Project the 201 single-resource envelope into a flat {@see VideoData}.
     */
    public function createDtoFromResponse(Response $response): VideoData
    {
        return VideoData::fromJsonApi(
            data: (array) $response->json('data'),
            included: (array) $response->json('included', []),
        );
    }
}
