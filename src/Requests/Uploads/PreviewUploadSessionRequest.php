<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Uploads;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\SendsPayload;
use Lakeview\Sdk\Data\CostEnvelopeData;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Sends the same `POST /uploads` as CreateUploadSessionRequest, plus a
 * `Prefer: dry-run` header (RFC 7240). The server then checks quota and estimates the
 * cost without creating anything: no upload session and no storage objects. The reply
 * has no `data`, only `meta`, with the cost under `meta.cost`.
 *
 * @implements ProducesDto<CostEnvelopeData>
 */
final class PreviewUploadSessionRequest extends Request implements HasBody, ProducesDto
{
    use HasIdempotencyKey;
    use SendsPayload;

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
        return MissingFieldException::whileReading($response, fn (): CostEnvelopeData => CostEnvelopeData::fromArray((array) $response->json('meta.cost', [])));
    }

    /** @return array<string, string> */
    protected function defaultHeaders(): array
    {
        return ['Prefer' => self::PREFER_DRY_RUN];
    }
}
