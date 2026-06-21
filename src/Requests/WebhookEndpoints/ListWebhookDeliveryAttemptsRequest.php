<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\WebhookEndpoints;

use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Data\WebhookDeliveryAttemptData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * List the tenant's webhook delivery attempts:
 * `GET /api/v1/account/webhook/delivery-attempts`.
 *
 * Maps to operationId `v1.account.webhook.delivery-attempts.index`. Each entry
 * records one outbound POST against a subscribed endpoint. The response is
 * projected into a single-page {@see PaginatedCollection} of flat
 * {@see WebhookDeliveryAttemptData} DTOs (nextUrl/prevUrl will be null).
 */
class ListWebhookDeliveryAttemptsRequest extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/account/webhook/delivery-attempts';
    }

    /**
     * Project the JSON:API list envelope into a paginated collection of flat
     * {@see WebhookDeliveryAttemptData} DTOs.
     *
     * @return PaginatedCollection<WebhookDeliveryAttemptData>
     */
    public function createDtoFromResponse(Response $response): PaginatedCollection
    {
        return PaginatedCollection::fromJsonApi(
            payload: (array) $response->json(),
            itemFactory: static fn (array $item): WebhookDeliveryAttemptData => WebhookDeliveryAttemptData::fromJsonApi($item),
        );
    }
}
