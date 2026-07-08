<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\LiveStreams;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\LiveStreamData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Bring a reserved Live Stream live: `POST /api/v1/live-streams/{liveStream}/go-live`.
 *
 * Maps to operationId `v1.live-streams.go-live`. The transition is synchronous:
 * the 200 response carries the updated `LiveStreamResource`, projected into a
 * flat {@see LiveStreamData}. There is no request body.
 *
 * This is a mutating request and therefore carries an auto-generated
 * Idempotency-Key so a retried go-live deduplicates against the original.
 */
class GoLiveRequest extends Request
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    protected Method $method = Method::POST;

    public function __construct(private readonly string $liveStreamId) {}

    public function resolveEndpoint(): string
    {
        return "/live-streams/{$this->encodePathParameter($this->liveStreamId)}/go-live";
    }

    public function createDtoFromResponse(Response $response): LiveStreamData
    {
        return LiveStreamData::fromJsonApi((array) $response->json('data'));
    }
}
