<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\WebhookEndpoints;

use Lakeview\Sdk\Concerns\HydratesDataList;
use Lakeview\Sdk\Data\WebhookDeadLetterData;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

final class ListWebhookDeadLettersRequest extends Request
{
    use HydratesDataList;

    #[Override]
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/account/webhook/dead-letters';
    }

    /** @return list<WebhookDeadLetterData> */
    public function createDtoFromResponse(Response $response): array
    {
        return $this->listFrom($response, WebhookDeadLetterData::fromJsonApi(...));
    }
}
