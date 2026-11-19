<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\WebhookEndpoints;

use Lakeview\Sdk\Concerns\HydratesDataList;
use Lakeview\Sdk\Data\WebhookDeliveryAttemptData;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

final class ListWebhookDeliveryAttemptsRequest extends Request
{
    use HydratesDataList;

    #[Override]
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/account/webhook/delivery-attempts';
    }

    /** @return list<WebhookDeliveryAttemptData> */
    public function createDtoFromResponse(Response $response): array
    {
        return $this->listFrom($response, WebhookDeliveryAttemptData::fromJsonApi(...));
    }
}
