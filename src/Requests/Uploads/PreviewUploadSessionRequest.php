<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Uploads;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\CostEnvelopeData;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Sends the same `POST /uploads` as CreateUploadSessionRequest, plus a
 * `Prefer: dry-run` header (RFC 7240). The server then checks quota and estimates the
 * cost without creating anything: no upload session and no storage objects. The reply
 * has no `data`, only `meta`, with the cost under `meta.cost`.
 */
final class PreviewUploadSessionRequest extends Request implements HasBody
{
    use HasIdempotencyKey;
    use HasJsonBody;

    private const string PREFER_DRY_RUN = 'dry-run';

    #[Override]
    protected Method $method = Method::POST;

    /** @param  array{file_name: string, file_size: int, content_type: string}  $payload  The create body to price. */
    public function __construct(private readonly array $payload) {}

    public function resolveEndpoint(): string
    {
        return '/uploads';
    }

    public function createDtoFromResponse(Response $response): CostEnvelopeData
    {
        return CostEnvelopeData::fromArray((array) $response->json('meta.cost', []));
    }

    /** @return array<string, string> */
    protected function defaultHeaders(): array
    {
        return ['Prefer' => self::PREFER_DRY_RUN];
    }

    /** @return array<string, mixed> */
    protected function defaultBody(): array
    {
        return $this->payload;
    }
}
