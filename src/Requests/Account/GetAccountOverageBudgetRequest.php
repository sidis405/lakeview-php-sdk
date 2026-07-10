<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Account;

use Lakeview\Sdk\Data\AccountOverageBudgetData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Fetch the account overage budget: `GET /api/v1/account/overage-budget`.
 *
 * Maps to operationId `v1.account.overage-budget.show`.
 */
class GetAccountOverageBudgetRequest extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/account/overage-budget';
    }

    public function createDtoFromResponse(Response $response): AccountOverageBudgetData
    {
        return AccountOverageBudgetData::fromJsonApi((array) $response->json('data'));
    }
}
