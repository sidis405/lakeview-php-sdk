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
 * End a live Live Stream: `POST /api/v1/live-streams/{liveStream}/end`.
 *
 * Maps to operationId `v1.live-streams.end`. The transition is synchronous: the
 * 200 response carries the updated `LiveStreamResource`, projected into a flat
 * {@see LiveStreamData}. There is no request body.
 *
 * This is a mutating request and therefore carries an auto-generated
 * Idempotency-Key so a retried end deduplicates against the original.
 */
class EndLiveStreamRequest extends Request
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    protected Method $method = Method::POST;

    public function __construct(private readonly string $liveStreamId) {}

    public function resolveEndpoint(): string
    {
        return "/live-streams/{$this->encodePathParameter($this->liveStreamId)}/end";
    }

    public function createDtoFromResponse(Response $response): LiveStreamData
    {
        return LiveStreamData::fromJsonApi((array) $response->json('data'));
    }
}
