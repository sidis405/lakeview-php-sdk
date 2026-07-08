<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\WebhookEndpoints;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Delete a webhook endpoint: `DELETE /api/v1/webhook-endpoints/{webhookEndpoint}`.
 *
 * Maps to operationId `v1.webhook-endpoints.destroy`. The server replies `204 No
 * Content`, so there is no DTO to project; the resource method returns void and
 * relies on the response throw path to surface a failure.
 */
class DeleteWebhookEndpointRequest extends Request
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    protected Method $method = Method::DELETE;

    public function __construct(private readonly string $webhookEndpointId) {}

    public function resolveEndpoint(): string
    {
        return "/webhook-endpoints/{$this->encodePathParameter($this->webhookEndpointId)}";
    }
}
