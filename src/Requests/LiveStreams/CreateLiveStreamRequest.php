<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\LiveStreams;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Concerns\SendsPayload;
use Lakeview\Sdk\Data\LiveStreamData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * This response is the only one that includes the stream key the encoder sends with.
 * The Idempotency-Key stops a retried create from making a second stream. A caller that
 * can retry across requests (a queued job, a second page load) sets its own stable key, one
 * per reserve attempt, so the second request names the first one's stream.
 * `latency_tier` can be `realtime` here only with `source: studio`, a Shorelive Studio
 * stream, which only a Team's Shorelive key may reserve. A Studio reserve must send
 * `dvr_mode: false`, or it gets a 422. Meeting-bridged streams are `realtime` too.
 *
 * @implements ProducesDto<LiveStreamData>
 */
final class CreateLiveStreamRequest extends Request implements HasBody, ProducesDto
{
    use HasIdempotencyKey;
    use HydratesData;
    use SendsPayload;

    #[Override]
    protected Method $method = Method::POST;

    /** @param  array{title: string, dvr_mode?: bool, source?: 'encoder'|'studio', latency_tier?: 'normal'|'realtime', scheduled_start_at?: string|null, planned_minutes?: int|null, field_schema_id?: int|string, custom_fields?: array<string, mixed>}  $payload */
    public function __construct(private readonly array $payload, ?string $idempotencyKey = null)
    {
        $this->idempotencyKey = $idempotencyKey;
    }

    public function resolveEndpoint(): string
    {
        return '/live-streams';
    }

    public function createDtoFromResponse(Response $response): LiveStreamData
    {
        return $this->oneFrom($response, LiveStreamData::fromJsonApi(...));
    }
}
