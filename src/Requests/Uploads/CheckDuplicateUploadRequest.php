<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Uploads;

use Lakeview\Sdk\Data\DuplicateContentData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Check for duplicate uploaded content: `GET /api/v1/uploads/duplicate-check`.
 *
 * Maps to operationId `v1.uploads.duplicate-check`.
 */
class CheckDuplicateUploadRequest extends Request
{
    protected Method $method = Method::GET;

    public function __construct(private readonly string $contentHash) {}

    public function resolveEndpoint(): string
    {
        return '/uploads/duplicate-check';
    }

    protected function defaultQuery(): array
    {
        return ['content_hash' => $this->contentHash];
    }

    public function createDtoFromResponse(Response $response): DuplicateContentData
    {
        return DuplicateContentData::fromJsonApi((array) $response->json('data'));
    }
}
