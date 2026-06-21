<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Uploads;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\CostEnvelopeData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Preview the storage cost of opening an upload session: a dry-run
 * `POST /api/v1/uploads`.
 *
 * Hits the same `v1.uploads.store` endpoint with the same create body, but
 * carries the `Prefer: dry-run` preference (RFC 7240) so the server runs the
 * quota gate and the cost estimate with zero side effects: no S3 work, no Upload
 * Session row. The reply is a meta-only JSON:API document whose `meta.cost`
 * carries the {@see CostEnvelopeData}, never a `data` resource.
 */
class PreviewUploadSessionRequest extends Request implements HasBody
{
    use HasIdempotencyKey;
    use HasJsonBody;

    /** The RFC 7240 Prefer preference token that requests a dry-run. */
    private const PREFER_DRY_RUN = 'dry-run';

    protected Method $method = Method::POST;

    /**
     * @param  array{file_name: string, file_size: int, content_type: string}  $payload  The create body to price.
     */
    public function __construct(private readonly array $payload) {}

    public function resolveEndpoint(): string
    {
        return '/uploads';
    }

    /**
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        return ['Prefer' => self::PREFER_DRY_RUN];
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->payload;
    }

    /**
     * Project the meta-only dry-run document's `meta.cost` into a {@see CostEnvelopeData}.
     */
    public function createDtoFromResponse(Response $response): CostEnvelopeData
    {
        return CostEnvelopeData::fromArray((array) $response->json('meta.cost', []));
    }
}
