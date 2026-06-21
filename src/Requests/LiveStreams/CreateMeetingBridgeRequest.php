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
 * Bring a meeting live through the bridge: `POST /api/v1/live-streams/meeting`.
 *
 * Maps to operationId `v1.live-streams.meeting`. The JSON body carries the
 * meeting URL (the platform is auto-detected), the capture layout, and the
 * start-time choice (`now` or a future `scheduled` time). The 201 response is a
 * `LiveStreamResource` with a populated `bridge` sub-object, projected into a
 * flat {@see LiveStreamData}.
 *
 * This is a mutating request and therefore carries an auto-generated
 * Idempotency-Key so a retried bridge create deduplicates against the original.
 *
 * `scheduled_start_at` is sent only for a `scheduled` start; only keys the
 * caller actually set are passed through.
 */
class CreateMeetingBridgeRequest extends Request implements HasBody
{
    use HasIdempotencyKey;
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  array{title: string, meeting_url: string, layout: string, start: string, scheduled_start_at?: string|null}  $payload  The bridge create body.
     */
    public function __construct(private readonly array $payload) {}

    public function resolveEndpoint(): string
    {
        return '/live-streams/meeting';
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
