<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\LiveStreams;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\LiveStreamData;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * The server detects the platform from `meeting_url`. Send `scheduled_start_at`
 * only for a `scheduled` start.
 */
final class CreateMeetingBridgeRequest extends Request implements HasBody
{
    use HasIdempotencyKey;
    use HasJsonBody;
    use HydratesData;

    #[Override]
    protected Method $method = Method::POST;

    /** @param  array{title: string, meeting_url: string, layout: string, start: string, scheduled_start_at?: string|null}  $payload */
    public function __construct(private readonly array $payload) {}

    public function resolveEndpoint(): string
    {
        return '/live-streams/meeting';
    }

    public function createDtoFromResponse(Response $response): LiveStreamData
    {
        return $this->oneFrom($response, LiveStreamData::fromJsonApi(...));
    }

    /** @return array<string, mixed> */
    protected function defaultBody(): array
    {
        return $this->payload;
    }
}
