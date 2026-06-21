<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\WebhookEndpoints;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\WebhookEndpointData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Create a webhook endpoint: `POST /api/v1/webhook-endpoints`.
 *
 * Maps to operationId `v1.webhook-endpoints.store`. The JSON body declares the
 * delivery URL, the subscription set, and an optional status. The created
 * endpoint is projected into a flat {@see WebhookEndpointData}.
 */
class CreateWebhookEndpointRequest extends Request implements HasBody
{
    use HasIdempotencyKey;
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  array{url: string, subscriptions: array<string>, status?: string}  $payload  The create body.
     */
    public function __construct(private readonly array $payload) {}

    public function resolveEndpoint(): string
    {
        return '/webhook-endpoints';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->payload;
    }

    public function createDtoFromResponse(Response $response): WebhookEndpointData
    {
        return WebhookEndpointData::fromJsonApi((array) $response->json('data'));
    }
}
