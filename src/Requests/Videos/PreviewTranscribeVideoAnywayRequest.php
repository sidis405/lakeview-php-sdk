<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Videos;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\CostEnvelopeData;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Sends the same `POST /videos/{video}/transcribe-anyway` as TranscribeVideoAnywayRequest,
 * plus a `Prefer: dry-run` header (RFC 7240). The server then estimates the cost and
 * starts nothing. The reply has no `data`, only `meta`, with the cost under `meta.cost`.
 *
 * @implements ProducesDto<CostEnvelopeData>
 */
final class PreviewTranscribeVideoAnywayRequest extends Request implements ProducesDto
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    #[Override]
    protected Method $method = Method::POST;

    public function __construct(private readonly string $videoId) {}

    public function resolveEndpoint(): string
    {
        return "/videos/{$this->encodePathParameter($this->videoId)}/transcribe-anyway";
    }

    public function createDtoFromResponse(Response $response): CostEnvelopeData
    {
        return MissingFieldException::whileReading($response, fn (): CostEnvelopeData => CostEnvelopeData::fromArray((array) $response->json('meta.cost', [])));
    }

    /** @return array<string, string> */
    protected function defaultHeaders(): array
    {
        return ['Prefer' => 'dry-run'];
    }
}
