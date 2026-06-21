<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Uploads;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\UploadPlan;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Resume an interrupted upload session: `POST /api/v1/uploads/{id}/resume`.
 *
 * Maps to operationId `v1.uploads.resume`. The response has the same shape as
 * create — projected into an {@see UploadPlan} — but `presigned_urls` covers
 * only the remaining parts and `completed_parts` carries the ETags of the parts
 * already stored.
 */
class ResumeUploadSessionRequest extends Request
{
    use HasIdempotencyKey;

    protected Method $method = Method::POST;

    public function __construct(private readonly string $uploadSessionId) {}

    public function resolveEndpoint(): string
    {
        return "/uploads/{$this->uploadSessionId}/resume";
    }

    /**
     * Project the resume response (`data` + top-level `meta`) into an {@see UploadPlan}.
     */
    public function createDtoFromResponse(Response $response): UploadPlan
    {
        return UploadPlan::fromResponse(
            data: (array) $response->json('data'),
            meta: (array) $response->json('meta', []),
        );
    }
}
