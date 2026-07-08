<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\WebhookEndpoints;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\WebhookEndpointData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Replace a webhook endpoint: `PUT /api/v1/webhook-endpoints/{webhookEndpoint}`.
 *
 * Maps to operationId `v1.webhook-endpoints.update`. The JSON body carries the
 * full desired state (delivery URL, subscription set, optional status). The
 * updated endpoint is projected into a flat {@see WebhookEndpointData}.
 */
class UpdateWebhookEndpointRequest extends Request implements HasBody
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HasJsonBody;

    protected Method $method = Method::PUT;

    /**
     * @param  array{url: string, subscriptions: array<string>, status?: string}  $payload  The replacement body.
     */
    public function __construct(
        private readonly string $webhookEndpointId,
        private readonly array $payload,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/webhook-endpoints/{$this->encodePathParameter($this->webhookEndpointId)}";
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
