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
 * The server detects the platform from `meeting_url`. Send `scheduled_start_at`
 * only for a `scheduled` start.
 *
 * @implements ProducesDto<LiveStreamData>
 */
final class CreateMeetingBridgeRequest extends Request implements HasBody, ProducesDto
{
    use HasIdempotencyKey;
    use HydratesData;
    use SendsPayload;

    #[Override]
    protected Method $method = Method::POST;

    /** @param  array{title: string, meeting_url: string, layout: string, start: string, in_english: bool, scheduled_start_at?: string|null, planned_minutes?: int|null, restream_from?: string|null, screen_share?: 'overlap'|'beside'|'hide'|null, field_schema_id?: int|string, custom_fields?: array<string, mixed>}  $payload */
    public function __construct(private readonly array $payload) {}

    public function resolveEndpoint(): string
    {
        return '/live-streams/meeting';
    }

    public function createDtoFromResponse(Response $response): LiveStreamData
    {
        return $this->oneFrom($response, LiveStreamData::fromJsonApi(...));
    }
}
