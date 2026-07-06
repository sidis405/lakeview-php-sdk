<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\WebhookEndpoints;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\WebhookSecretData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Rotate a webhook endpoint's signing secret:
 * `POST /api/v1/webhook-endpoints/{webhookEndpoint}/secret`.
 *
 * Maps to operationId `v1.webhook-endpoints.secret.rotate`. The response is the
 * webhook-endpoints resource carrying the freshly minted plaintext
 * `signing_secret`, returned exactly once. It is projected into a flat
 * {@see WebhookSecretData} so the one-time secret is surfaced explicitly.
 */
class RotateWebhookEndpointSecretRequest extends Request
{
    use EncodesPathParameters;
    use HasIdempotencyKey;

    protected Method $method = Method::POST;

    public function __construct(private readonly string $webhookEndpointId) {}

    public function resolveEndpoint(): string
    {
        return "/webhook-endpoints/{$this->encodePathParameter($this->webhookEndpointId)}/secret";
    }

    public function createDtoFromResponse(Response $response): WebhookSecretData
    {
        return WebhookSecretData::fromJsonApi((array) $response->json('data'));
    }
}
