<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\WebhookEndpoints;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Saloon\Enums\Method;
use Saloon\Http\Request;

final class DeleteWebhookEndpointRequest extends Request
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
