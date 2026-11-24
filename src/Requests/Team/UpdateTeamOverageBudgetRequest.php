<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Team;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Concerns\SendsPayload;
use Lakeview\Sdk\Data\TeamOverageBudgetData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/** @implements ProducesDto<TeamOverageBudgetData> */
final class UpdateTeamOverageBudgetRequest extends Request implements HasBody, ProducesDto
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
        return '/team/overage-budget';
    }

    public function createDtoFromResponse(Response $response): TeamOverageBudgetData
    {
        return $this->oneFrom($response, TeamOverageBudgetData::fromJsonApi(...));
    }
}
