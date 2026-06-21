<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Uploads;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\UploadPlan;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Open a multipart upload session: `POST /api/v1/uploads`.
 *
 * Maps to operationId `v1.uploads.store`. The JSON body declares the file
 * (name, size, content type, optional probe hints). The response carries the
 * server-decided part size and the presigned URLs for every part, projected
 * into an {@see UploadPlan}.
 */
class CreateUploadSessionRequest extends Request implements HasBody
{
    use HasIdempotencyKey;
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  array{file_name: string, file_size: int, content_type: string}  $payload  The create body.
     */
    public function __construct(private readonly array $payload) {}

    public function resolveEndpoint(): string
    {
        return '/uploads';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->payload;
    }

    /**
     * Project the create response (`data` + top-level `meta`) into an {@see UploadPlan}.
     */
    public function createDtoFromResponse(Response $response): UploadPlan
    {
        return UploadPlan::fromResponse(
            data: (array) $response->json('data'),
            meta: (array) $response->json('meta', []),
        );
    }
}
