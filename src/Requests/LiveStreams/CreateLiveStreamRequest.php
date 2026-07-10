<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\LiveStreams;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\LiveStreamData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Reserve an encoder Live Stream: `POST /api/v1/live-streams`.
 *
 * Maps to operationId `v1.live-streams.store`. The JSON body declares the title,
 * archival mode, and latency tier. The 201 response is a
 * `LiveStreamCredentialResource`: the only point at which the one-time ingest
 * credential is disclosed, surfaced on the returned {@see LiveStreamData} as
 * `$stream->ingestServerUrl` and `$stream->ingestStreamKey`.
 *
 * This is a mutating request and therefore carries an auto-generated
 * Idempotency-Key so a retried reserve deduplicates against the original within
 * the server's replay window instead of reserving twice.
 *
 * `dvr_mode` and `latency_tier` are optional; when omitted the server applies
 * its defaults. `latency_tier` accepts `normal` or `low_latency` here;
 * `realtime` is rejected on encoder reserve because the v1 relay plane is
 * bridged/meeting streams only, though reads can surface `realtime` after the
 * server mints it for a meeting stream. Only keys the caller actually set are
 * sent.
 */
class CreateLiveStreamRequest extends Request implements HasBody
{
    use HasIdempotencyKey;
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  array{title: string, dvr_mode?: bool, latency_tier?: string}  $payload  The reserve body.
     */
    public function __construct(private readonly array $payload) {}

    public function resolveEndpoint(): string
    {
        return '/live-streams';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->payload;
    }

    public function createDtoFromResponse(Response $response): LiveStreamData
    {
        return LiveStreamData::fromJsonApi((array) $response->json('data'));
    }
}
