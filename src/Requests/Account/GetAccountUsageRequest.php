<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Account;

use Lakeview\Sdk\Data\UsageStatsData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Fetch the account usage meters: `GET /api/v1/account/usage`.
 *
 * Maps to operationId `v1.account.usage`. The JSON:API envelope is projected
 * into a flat {@see UsageStatsData} DTO, exposing the billed-capacity meter
 * lines with their plan caps and the declared entitlement flags.
 */
class GetAccountUsageRequest extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/account/usage';
    }

    public function createDtoFromResponse(Response $response): UsageStatsData
    {
        return UsageStatsData::fromJsonApi((array) $response->json('data'));
    }
}
