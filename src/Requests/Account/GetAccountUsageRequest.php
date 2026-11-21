<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Account;

use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\UsageStatsData;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

final class GetAccountUsageRequest extends Request
{
    use HydratesData;

    #[Override]
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/account/usage';
    }

    public function createDtoFromResponse(Response $response): UsageStatsData
    {
        return $this->oneFrom($response, UsageStatsData::fromJsonApi(...));
    }
}
