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
 * This response is the only one that includes the stream key the encoder sends with.
 * The Idempotency-Key stops a retried create from making a second stream.
 * `latency_tier` can't be `realtime` here: only meeting-bridged streams use it.
 * A read of a meeting-bridged stream can still return `realtime`.
 */
final class CreateLiveStreamRequest extends Request implements HasBody
{
    use HasIdempotencyKey;
    use HasJsonBody;
    use HydratesData;

    #[Override]
    protected Method $method = Method::POST;

    /** @param  array{title: string, dvr_mode?: bool, latency_tier?: string}  $payload */
    public function __construct(private readonly array $payload) {}

    public function resolveEndpoint(): string
    {
        return '/live-streams';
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
