<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\WebhookEndpoints;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\WebhookEndpointData;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

final class CreateWebhookEndpointRequest extends Request implements HasBody
{
    use HasIdempotencyKey;
    use HasJsonBody;
    use HydratesData;

    #[Override]
    protected Method $method = Method::POST;

    /** @param  array{url: string, subscriptions: array<string>, status?: string}  $payload */
    public function __construct(private readonly array $payload) {}

    public function resolveEndpoint(): string
    {
        return '/webhook-endpoints';
    }

    public function createDtoFromResponse(Response $response): WebhookEndpointData
    {
        return $this->oneFrom($response, WebhookEndpointData::fromJsonApi(...));
    }

    /** @return array<string, mixed> */
    protected function defaultBody(): array
    {
        return $this->payload;
    }
}
