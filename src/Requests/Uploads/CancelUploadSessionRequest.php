<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Uploads;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\UploadSessionData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Cancel an upload session: `POST /api/v1/uploads/{id}/cancel`.
 *
 * Maps to operationId `v1.uploads.cancel`. Returns the cancelled session,
 * projected into a flat {@see UploadSessionData}.
 */
class CancelUploadSessionRequest extends Request
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    protected Method $method = Method::POST;

    public function __construct(private readonly string $uploadSessionId) {}

    public function resolveEndpoint(): string
    {
        return "/uploads/{$this->encodePathParameter($this->uploadSessionId)}/cancel";
    }

    public function createDtoFromResponse(Response $response): UploadSessionData
    {
        return UploadSessionData::fromJsonApi((array) $response->json('data'));
    }
}
