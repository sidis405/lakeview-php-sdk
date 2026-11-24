<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Account;

use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\AccountOverageBudgetData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/** @implements ProducesDto<AccountOverageBudgetData> */
final class GetAccountOverageBudgetRequest extends Request implements ProducesDto
{
    use HydratesData;

    #[Override]
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/account/overage-budget';
    }

    public function createDtoFromResponse(Response $response): AccountOverageBudgetData
    {
        return $this->oneFrom($response, AccountOverageBudgetData::fromJsonApi(...));
    }
}
