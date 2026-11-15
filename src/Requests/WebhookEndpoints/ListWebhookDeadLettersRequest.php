<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\WebhookEndpoints;

use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Data\WebhookDeadLetterData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

final class ListWebhookDeadLettersRequest extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/account/webhook/dead-letters';
    }

    /** @return PaginatedCollection<WebhookDeadLetterData> */
    public function createDtoFromResponse(Response $response): PaginatedCollection
    {
        return PaginatedCollection::fromJsonApi(
            payload: (array) $response->json(),
            itemFactory: static fn (array $item): WebhookDeadLetterData => WebhookDeadLetterData::fromJsonApi($item),
        );
    }
}
