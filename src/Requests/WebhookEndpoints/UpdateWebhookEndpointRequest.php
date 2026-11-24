<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\WebhookEndpoints;

use Lakeview\Sdk\Concerns\EncodesPathParameters;
use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Concerns\SendsPayload;
use Lakeview\Sdk\Data\WebhookEndpointData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * PUT replaces the whole endpoint, so send the full desired state.
 *
 * @implements ProducesDto<WebhookEndpointData>
 */
final class UpdateWebhookEndpointRequest extends Request implements HasBody, ProducesDto
{
    use EncodesPathParameters;
    use HasIdempotencyKey;
    use HydratesData;
    use SendsPayload;

    #[Override]
    protected Method $method = Method::PUT;

    /** @param  array{url: string, subscriptions: array<string>, status?: string}  $payload */
    public function __construct(
        private readonly string $webhookEndpointId,
        private readonly array $payload,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/webhook-endpoints/{$this->encodePathParameter($this->webhookEndpointId)}";
    }

    public function createDtoFromResponse(Response $response): WebhookEndpointData
    {
        return $this->oneFrom($response, WebhookEndpointData::fromJsonApi(...));
    }
}
