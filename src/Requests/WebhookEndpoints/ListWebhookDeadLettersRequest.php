<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\WebhookEndpoints;

use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Data\WebhookDeadLetterData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * List the tenant's webhook dead letters:
 * `GET /api/v1/account/webhook/dead-letters`.
 *
 * Maps to operationId `v1.account.webhook.dead-letters.index`. Each entry is an
 * outbound delivery that exhausted every retry. The response is projected into a
 * single-page {@see PaginatedCollection} of flat {@see WebhookDeadLetterData}
 * DTOs (nextUrl/prevUrl will be null).
 */
class ListWebhookDeadLettersRequest extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/account/webhook/dead-letters';
    }

    /**
     * Project the JSON:API list envelope into a paginated collection of flat
     * {@see WebhookDeadLetterData} DTOs.
     *
     * @return PaginatedCollection<WebhookDeadLetterData>
     */
    public function createDtoFromResponse(Response $response): PaginatedCollection
    {
        return PaginatedCollection::fromJsonApi(
            payload: (array) $response->json(),
            itemFactory: static fn (array $item): WebhookDeadLetterData => WebhookDeadLetterData::fromJsonApi($item),
        );
    }
}
