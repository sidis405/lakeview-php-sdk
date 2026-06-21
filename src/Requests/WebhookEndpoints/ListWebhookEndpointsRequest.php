<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\WebhookEndpoints;

use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Data\WebhookEndpointData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * List the tenant's webhook endpoints: `GET /api/v1/webhook-endpoints`.
 *
 * Maps to operationId `v1.webhook-endpoints.index`. The endpoint returns the
 * full collection without server-side pagination; the response is projected
 * into a single-page {@see PaginatedCollection} of flat
 * {@see WebhookEndpointData} DTOs (nextUrl/prevUrl will be null). The wrapper is
 * kept so a later paginated revision reuses the same seam without a break.
 */
class ListWebhookEndpointsRequest extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/webhook-endpoints';
    }

    /**
     * Project the JSON:API list envelope into a paginated collection of flat
     * {@see WebhookEndpointData} DTOs.
     *
     * @return PaginatedCollection<WebhookEndpointData>
     */
    public function createDtoFromResponse(Response $response): PaginatedCollection
    {
        return PaginatedCollection::fromJsonApi(
            payload: (array) $response->json(),
            itemFactory: static fn (array $item): WebhookEndpointData => WebhookEndpointData::fromJsonApi($item),
        );
    }
}
