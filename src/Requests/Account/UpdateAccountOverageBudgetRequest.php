<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Account;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Data\AccountOverageBudgetData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Set or clear the account overage budget: `POST /api/v1/account/overage-budget`.
 *
 * Maps to operationId `v1.account.overage-budget.update`.
 */
class UpdateAccountOverageBudgetRequest extends Request implements HasBody
{
    use HasIdempotencyKey;
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  array{budget_dollars?: int|float|null}  $payload  The budget body.
     */
    public function __construct(private readonly array $payload = []) {}

    public function resolveEndpoint(): string
    {
        return '/account/overage-budget';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->payload;
    }

    public function createDtoFromResponse(Response $response): AccountOverageBudgetData
    {
        return AccountOverageBudgetData::fromJsonApi((array) $response->json('data'));
    }
}
