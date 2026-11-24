<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\WebhookEndpoints;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\WebhookSecretData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * The new `signing_secret` is returned only in this response.
 *
 * @implements ProducesDto<WebhookSecretData>
 */
final class RotateWebhookEndpointSecretRequest extends Request implements ProducesDto
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HydratesData;

    #[Override]
    protected Method $method = Method::POST;

    public function __construct(private readonly string $webhookEndpointId) {}

    public function resolveEndpoint(): string
    {
        return "/webhook-endpoints/{$this->encodePathParameter($this->webhookEndpointId)}/secret";
    }

    public function createDtoFromResponse(Response $response): WebhookSecretData
    {
        return $this->oneFrom($response, WebhookSecretData::fromJsonApi(...));
    }
}
