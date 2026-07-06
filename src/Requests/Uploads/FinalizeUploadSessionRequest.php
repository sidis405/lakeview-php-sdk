<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Uploads;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\VideoData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Finalize a multipart upload: `POST /api/v1/uploads/{id}/finalize`.
 *
 * Maps to operationId `v1.uploads.finalize`. The body carries the part manifest
 * (`{part_number, etag}` in part order) and the required `source_metadata` key.
 * The server assembles the parts and returns the created Video, projected into
 * a flat {@see VideoData}.
 */
class FinalizeUploadSessionRequest extends Request implements HasBody
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  array{parts: list<array{part_number: int, etag: string}>, source_metadata: array<string, mixed>, folder_id?: int}  $payload  The finalize body.
     */
    public function __construct(
        private readonly string $uploadSessionId,
        private readonly array $payload,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/uploads/{$this->encodePathParameter($this->uploadSessionId)}/finalize";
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
