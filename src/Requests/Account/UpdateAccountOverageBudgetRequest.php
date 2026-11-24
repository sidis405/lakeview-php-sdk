<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Account;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Concerns\SendsPayload;
use Lakeview\Sdk\Data\AccountOverageBudgetData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/** @implements ProducesDto<AccountOverageBudgetData> */
final class UpdateAccountOverageBudgetRequest extends Request implements HasBody, ProducesDto
{
    use HasIdempotencyKey;
    use HydratesData;
    use SendsPayload;

    #[Override]
    protected Method $method = Method::POST;

    /** @param  array{budget_dollars?: int|float|null}  $payload  A null `budget_dollars` clears the budget. */
    public function __construct(private readonly array $payload = []) {}

    public function resolveEndpoint(): string
    {
        return '/account/overage-budget';
    }

    public function createDtoFromResponse(Response $response): AccountOverageBudgetData
    {
        return $this->oneFrom($response, AccountOverageBudgetData::fromJsonApi(...));
    }
}
