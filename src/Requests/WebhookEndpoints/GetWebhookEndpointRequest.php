<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\WebhookEndpoints;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Data\WebhookEndpointData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Fetch a single webhook endpoint: `GET /api/v1/webhook-endpoints/{webhookEndpoint}`.
 *
 * Maps to operationId `v1.webhook-endpoints.show`. The JSON:API envelope is
 * projected into a flat {@see WebhookEndpointData}.
 */
class GetWebhookEndpointRequest extends Request
{
    use EncodesPathParameters;

    protected Method $method = Method::GET;

    public function __construct(private readonly string $webhookEndpointId) {}

    public function resolveEndpoint(): string
    {
        return "/webhook-endpoints/{$this->encodePathParameter($this->webhookEndpointId)}";
    }

    public function createDtoFromResponse(Response $response): WebhookEndpointData
    {
        return WebhookEndpointData::fromJsonApi((array) $response->json('data'));
    }
}
