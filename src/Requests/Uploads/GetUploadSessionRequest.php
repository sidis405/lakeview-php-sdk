<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Uploads;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\UploadSessionData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Fetch a single upload session by its ID: `GET /api/v1/uploads/{id}`.
 *
 * Maps to operationId `v1.uploads.show`. Projects the JSON:API envelope into a
 * flat {@see UploadSessionData}.
 */
class GetUploadSessionRequest extends Request
{
    use EncodesPathParameters;

    protected Method $method = Method::GET;

    public function __construct(private readonly string $uploadSessionId) {}

    public function resolveEndpoint(): string
    {
        return "/uploads/{$this->encodePathParameter($this->uploadSessionId)}";
    }

    public function createDtoFromResponse(Response $response): UploadSessionData
    {
        return UploadSessionData::fromJsonApi((array) $response->json('data'));
    }
}
